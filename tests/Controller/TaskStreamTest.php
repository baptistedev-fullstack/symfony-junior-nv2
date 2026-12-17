<?php

namespace App\Tests\Controller;

use App\Entity\Task;
use App\Tests\TaskTrait;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

class TaskStreamTest extends WebTestCase
{
    use TaskTrait;

    /** L'en-tête que Turbo ajoute à l'envoi d'un formulaire. */
    private const TURBO = ['HTTP_ACCEPT' => 'text/vnd.turbo-stream.html, text/html, application/xhtml+xml'];
    private const STREAM_TYPE = 'text/vnd.turbo-stream.html; charset=UTF-8';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    #[DataProvider('actions')]
    public function testEveryActionAnswersWithAStream(string $action, string $message): void
    {
        $id = $this->createTask('Acheter du pain')->getId();

        $crawler = $this->submit($action, $id);

        $this->assertStream(200, $message);
        $this->assertSame('replace', $crawler->filter('turbo-stream[target=tasks]')->attr('action'));
        // Avec method="morph", le formulaire ouvert dans une frame resterait ouvert.
        $this->assertCount(0, $crawler->filter('turbo-stream[method]'));
        $this->assertSame('update', $crawler->filter('turbo-stream[target=status]')->attr('action'));
        // Seul l'ajout touche au formulaire : une autre action n'efface pas un titre en cours de saisie.
        $this->assertCount('ajouter' === $action ? 3 : 2, $crawler->filter('turbo-stream'));
        // Le message est déjà dans le flux : la page suivante ne le répète pas.
        $this->client->request('GET', '/');
        $this->assertSelectorTextSame('#status', '');
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function actions(): iterable
    {
        yield 'ajout' => ['ajouter', 'Tâche ajoutée.'];
        yield 'état' => ['etat', 'Tâche terminée.'];
        yield 'modification' => ['modifier', 'Tâche modifiée.'];
        yield 'suppression' => ['supprimer', 'Tâche supprimée.'];
    }

    public function testStreamKeepsTheFilterAndTheSort(): void
    {
        $id = $this->createTask('Pain', createdAt: '2026-12-17 09:00')->getId();
        $this->createTask('Zeste', createdAt: '2026-12-17 11:00');
        $this->createTask('Beurre', createdAt: '2026-12-17 10:00');

        $crawler = $this->submit('etat', $id, '?etat=a-faire&tri=titre');

        $this->assertStream(200, 'Tâche terminée.');
        $tasks = $crawler->filter('turbo-stream[target=tasks]');
        $this->assertSame(['Beurre', 'Zeste'], $tasks->filter('li [role=checkbox]')->each(static fn (Crawler $node): string => $node->text()));
        $this->assertSame('2 tâches à faire', $tasks->filter('#todo-count')->text());
        $this->assertSame(['À faire', 'Par titre'], $tasks->filter('a[aria-current]')->each(static fn (Crawler $node): string => $node->text()));
        foreach ($tasks->filter('form')->extract(['action']) as $url) {
            $this->assertStringEndsWith('?etat=a-faire&tri=titre', $url);
        }
    }

    public function testAddStreamEmptiesTheForm(): void
    {
        $crawler = $this->submit('ajouter', 0, '?etat=a-faire&tri=titre');

        $stream = $crawler->filter('turbo-stream[target=new-task]');
        $this->assertSame('replace', $stream->attr('action'));
        $this->assertSame('/?etat=a-faire&tri=titre', $stream->filter('form#new-task')->attr('action'));
        $input = $stream->filter('input[name="task[title]"]');
        $this->assertSame('', (string) $input->attr('value'));
        $this->assertNotNull($input->attr('autofocus'));
        $this->assertCount(0, $stream->filter('.form-errors'));
    }

    public function testInvalidFormIsNotAStream(): void
    {
        $id = $this->createTask('Acheter du pain')->getId();

        foreach (['ajouter' => 'task_title', 'modifier' => "edit_title_$id"] as $action => $field) {
            $this->submit($action, $id, title: '   ');

            $this->assertResponseStatusCodeSame(422);
            $this->assertResponseHeaderSame('Content-Type', 'text/html; charset=UTF-8');
            $this->assertSelectorTextSame("#{$field}_error1", 'Erreur : Écrivez une tâche.');
            // Turbo remplace le champ : sans autofocus, le focus serait perdu.
            $this->assertSelectorExists("#{$field}[autofocus]");
        }
        $this->assertSelectorExists("turbo-frame#task-$id-frame #edit_title_$id");
    }

    #[DataProvider('actionsOnATask')]
    public function testDeletedTaskRefreshesTheList(string $action): void
    {
        $id = $this->createTask('Acheter du pain')->getId();
        $this->createTask('Ranger le bureau');

        $crawler = $this->submit($action, $id, beforeSubmit: function () use ($id): void {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            $entityManager->createQuery('DELETE FROM '.Task::class.' t WHERE t.id = :id')->execute(['id' => $id]);
            $entityManager->clear();
        });

        $this->assertStream(404, 'Cette tâche n\'existe plus.');
        $this->assertSame(['Ranger le bureau'], $crawler->filter('turbo-stream[target=tasks] li [role=checkbox]')->each(static fn (Crawler $node): string => $node->text()));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function add(): iterable
    {
        yield 'ajout' => ['ajouter'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function actionsOnATask(): iterable
    {
        yield 'état' => ['etat'];
        yield 'modification' => ['modifier'];
        yield 'suppression' => ['supprimer'];
    }

    public function testStreamShowsTheTitleAsText(): void
    {
        $title = '</template><b>';

        $crawler = $this->submit('ajouter', 0, title: $title);

        $this->assertCount(3, $crawler->filter('turbo-stream'));
        $this->assertCount(0, $crawler->filter('b'));
        $this->assertSame($title, $crawler->filter('turbo-stream[target=tasks] [role=checkbox]')->text());
    }

    public function testEditPageContainsTheFrameOfTheTask(): void
    {
        $id = $this->createTask('Acheter du pain')->getId();

        $this->client->request('GET', '/');
        $this->assertSelectorExists("li#task-$id > turbo-frame#task-$id-frame #edit-$id");

        $this->client->request('GET', "/taches/$id/modifier");
        $this->assertSelectorCount(1, 'turbo-frame');
        // Ouverte seule, cette page n'a pas de liste qu'un flux pourrait mettre à jour.
        $this->assertSelectorExists('turbo-frame[data-turbo="false"]');
        $this->assertSelectorExists("turbo-frame#task-$id-frame form #edit_title_{$id}[autofocus]");
        $this->assertAnySelectorTextSame("turbo-frame#task-$id-frame a", 'Annuler');
    }

    /**
     * Deux lignes peuvent être ouvertes ensemble : un id commun lierait le libellé et l'erreur au mauvais champ.
     */
    public function testEditFieldHasItsOwnIdForEachTask(): void
    {
        foreach ([$this->createTask()->getId(), $this->createTask()->getId()] as $id) {
            $this->submit('modifier', $id, title: '   ');

            $this->assertSelectorExists("input#edit_title_{$id}[name=\"edit[title]\"][aria-describedby=\"edit_title_{$id}_error1\"]");
            $this->assertSelectorExists("label[for=\"edit_title_$id\"]");
            $this->assertSelectorExists("li#edit_title_{$id}_error1");
        }
    }

    /**
     * Un autre site ne peut pas contourner le contrôle en demandant un flux.
     */
    #[DataProvider('add')]
    #[DataProvider('actionsOnATask')]
    public function testForgedRequestIsRefused(string $action): void
    {
        $id = $this->createTask('Acheter du pain')->getId();

        $this->submit($action, $id, server: ['HTTP_SEC_FETCH_SITE' => 'cross-site']);

        $this->assertResponseStatusCodeSame(\in_array($action, ['etat', 'supprimer'], true) ? 403 : 422);
        $this->assertStringNotContainsString('<turbo-stream', (string) $this->client->getResponse()->getContent());
        $task = $this->findTask((int) $id);
        $this->assertSame('Acheter du pain', $task?->getTitle());
        $this->assertFalse($task->isDone());
        $this->assertSame(1, static::getContainer()->get(EntityManagerInterface::class)->getRepository(Task::class)->count());
    }

    /**
     * Affiche la page de l'action, puis envoie son formulaire comme le fait Turbo.
     *
     * @param array<string, string> $server
     */
    private function submit(string $action, ?int $id, string $view = '', string $title = 'Nouveau titre', array $server = [], ?\Closure $beforeSubmit = null): Crawler
    {
        $crawler = $this->client->request('GET', ('modifier' === $action ? "/taches/$id/modifier" : '/').$view);
        [$button, $values] = match ($action) {
            'ajouter' => [$crawler->selectButton('Ajouter'), ['task[title]' => $title]],
            'modifier' => [$crawler->selectButton('Enregistrer'), ['edit[title]' => $title]],
            'etat' => [$crawler->filter("#toggle-$id"), []],
            'supprimer' => [$crawler->filter("#delete-$id"), []],
            default => throw new \LogicException('Action inconnue.'),
        };

        if (null !== $beforeSubmit) {
            $beforeSubmit();
        }

        return $this->client->submit($button->form(), $values, $server + self::TURBO);
    }

    private function assertStream(int $status, string $message): void
    {
        $this->assertResponseStatusCodeSame($status);
        $this->assertResponseHeaderSame('Content-Type', self::STREAM_TYPE);
        $this->assertSelectorTextSame('turbo-stream[target=status]', $message);
    }
}
