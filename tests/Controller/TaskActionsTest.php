<?php

namespace App\Tests\Controller;

use App\Entity\Task;
use App\Tests\TaskTrait;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class TaskActionsTest extends WebTestCase
{
    use TaskTrait;

    /** Une vue différente de la vue par défaut : chaque action doit y revenir. */
    private const VIEW = '?etat=a-faire&tri=titre';

    private const FORGED = ['HTTP_SEC_FETCH_SITE' => 'cross-site'];
    private const SAME_ORIGIN = ['HTTP_SEC_FETCH_SITE' => 'same-origin'];

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testAdd(): void
    {
        $this->client->request('GET', '/'.self::VIEW);

        $this->client->submitForm('Ajouter', ['task[title]' => "\u{00A0} Acheter du pain  "]);

        $this->assertReturnsToTheView('Tâche ajoutée.');
        $tasks = $this->allTasks();
        $this->assertCount(1, $tasks);
        $this->assertSame('Acheter du pain', $tasks[0]->getTitle());
        $this->assertFalse($tasks[0]->isDone());
        $this->assertEqualsWithDelta(time(), $tasks[0]->getCreatedAt()->getTimestamp(), 60);
        // Le message n'est montré qu'une fois.
        $this->client->request('GET', '/');
        $this->assertSelectorTextSame('#status', '');
    }

    public function testTitleOfExactly120CharactersIsAccepted(): void
    {
        $title = str_repeat('é', 120);
        $this->client->request('GET', '/');

        $this->client->submitForm('Ajouter', ['task[title]' => $title]);

        $this->assertResponseRedirects(null, 303);
        $this->assertSame($title, $this->allTasks()[0]->getTitle());
    }

    #[DataProvider('invalidTitles')]
    public function testInvalidTitleIsRefused(mixed $title, string $message): void
    {
        $id = $this->createTask('Acheter du pain')->getId();

        foreach ([['task', '/', 'task_title'], ['edit', "/taches/$id/modifier", "edit_title_$id"]] as [$form, $path, $field]) {
            $this->client->request('POST', $path, [$form => ['title' => $title, '_token' => 'csrf-token']], server: self::SAME_ORIGIN);

            $this->assertResponseStatusCodeSame(422);
            $this->assertSelectorCount(1, '.form-errors li');
            $this->assertSelectorTextSame("#{$field}_error1", 'Erreur : '.$message);
            $tasks = $this->allTasks();
            $this->assertCount(1, $tasks);
            $this->assertSame('Acheter du pain', $tasks[0]->getTitle());
        }
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function invalidTitles(): iterable
    {
        yield 'absent' => [null, 'Écrivez une tâche.'];
        yield 'vide' => ['', 'Écrivez une tâche.'];
        yield 'espaces, visibles ou non' => [" \u{00A0}\u{2003}\u{200B} ", 'Écrivez une tâche.'];
        yield 'trop long' => [str_repeat('é', 121), 'La tâche ne doit pas dépasser 120 caractères.'];
        yield 'UTF-8 invalide' => ["Caf\xE9", 'Ce champ contient des caractères non autorisés.'];
        yield 'octet nul' => ["Pa\0in", 'Ce champ contient des caractères non autorisés.'];
        yield 'retour à la ligne' => ["Pain\nBeurre", 'Ce champ contient des caractères non autorisés.'];
        yield 'sens de lecture inversé' => ["Pa\u{202E}in", 'Ce champ contient des caractères non autorisés.'];
        yield 'tableau' => [['Pain'], 'Ce champ contient des caractères non autorisés.'];
    }

    public function testTitleIsShownAsText(): void
    {
        $title = '<img src=x onerror=alert(1)></template><b>';
        $this->client->request('GET', '/');
        $this->client->submitForm('Ajouter', ['task[title]' => $title]);
        $id = $this->allTasks()[0]->getId();

        $this->client->request('GET', '/');
        $this->assertSelectorTextSame("#toggle-$id", $title);
        $this->assertSelectorTextSame("#edit-$id", "Modifier la tâche « $title »");
        $this->assertSelectorTextSame("#delete-$id", "Supprimer la tâche « $title »");
        $this->assertSelectorNotExists('main img, main b');

        $this->client->request('GET', "/taches/$id/modifier");
        $this->assertInputValueSame('edit[title]', $title);
        $this->assertSelectorNotExists('main img, main b');
    }

    public function testStateIsSetNotToggled(): void
    {
        $id = $this->createTask(done: false)->getId();
        $form = $this->client->request('GET', '/'.self::VIEW)->filter("#toggle-$id")->form();

        // Le même formulaire envoyé deux fois, comme un double clic ou deux onglets ouverts.
        foreach ([1, 2] as $_) {
            $this->client->submit($form);
            $this->assertReturnsToTheView('Tâche terminée.');
            $this->assertTrue($this->findTask($id)?->isDone());
        }

        $this->client->request('GET', '/?etat=terminees&tri=titre');
        $this->client->submit($this->client->getCrawler()->filter("#toggle-$id")->form());
        $this->assertResponseRedirects('/?etat=terminees&tri=titre', 303);
        $this->client->followRedirect();
        $this->assertSelectorTextSame('#status', 'Tâche à refaire.');
        $this->assertFalse($this->findTask($id)?->isDone());
    }

    #[DataProvider('invalidStates')]
    public function testInvalidStateChangesNothing(mixed $done): void
    {
        $todo = $this->createTask(done: false)->getId();
        $finished = $this->createTask(done: true)->getId();

        foreach ([$todo, $finished] as $id) {
            $this->client->request('POST', "/taches/$id/etat", ['done' => $done, '_csrf_token' => 'csrf-token'], server: self::SAME_ORIGIN);
            $this->assertResponseStatusCodeSame(400);
        }

        $this->assertFalse($this->findTask($todo)?->isDone());
        $this->assertTrue($this->findTask($finished)?->isDone());
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidStates(): iterable
    {
        yield 'absent' => [null];
        yield 'vide' => [''];
        yield 'inconnu' => ['x'];
        yield 'tableau' => [['1']];
    }

    public function testRename(): void
    {
        $id = $this->createTask('Acheter du pain', done: true)->getId();
        $this->client->request('GET', '/'.str_replace('a-faire', 'toutes', self::VIEW));
        $this->client->click($this->client->getCrawler()->filter("#edit-$id")->link());
        $this->assertInputValueSame('edit[title]', 'Acheter du pain');

        $this->client->submitForm('Enregistrer', ['edit[title]' => ' Acheter du beurre ']);

        $this->assertResponseRedirects('/?etat=toutes&tri=titre', 303);
        $this->client->followRedirect();
        $this->assertSelectorTextSame('#status', 'Tâche modifiée.');
        $this->assertSelectorTextSame("#toggle-$id", 'Acheter du beurre');
        $this->assertSame('Acheter du beurre', $this->findTask($id)?->getTitle());
        $this->assertTrue($this->findTask($id)->isDone());
    }

    public function testDelete(): void
    {
        $id = $this->createTask('Acheter du pain')->getId();
        $other = $this->createTask('Ranger le bureau')->getId();

        $this->submitAction('supprimer', $id);

        $this->assertReturnsToTheView('Tâche supprimée.');
        $this->assertNull($this->findTask($id));
        $this->assertNotNull($this->findTask($other));
    }

    #[DataProvider('actionsOnATask')]
    public function testActionOnADeletedTaskSaysSo(string $action): void
    {
        $id = $this->createTask()->getId();

        // La tâche disparaît dans un autre onglet, une fois la page affichée.
        $this->submitAction($action, $id, beforeSubmit: fn () => $this->removeTask($id));

        $this->assertReturnsToTheView('Cette tâche n\'existe plus.');
        $this->assertSame([], $this->allTasks());
    }

    public function testEditPageOfADeletedTaskIsNotFound(): void
    {
        $id = $this->createTask()->getId();
        $this->removeTask($id);

        foreach (['GET', 'HEAD'] as $method) {
            $this->client->request($method, "/taches/$id/modifier");
            $this->assertResponseStatusCodeSame(404);
        }
    }

    #[DataProvider('actionsOnATask')]
    #[DataProvider('add')]
    public function testForgedRequestChangesNothing(string $action): void
    {
        $id = $this->createTask('Acheter du pain', done: false)->getId();
        $status = \in_array($action, ['etat', 'supprimer'], true) ? 403 : 422;

        // Le vrai formulaire avec son jeton, mais envoyé par un autre site.
        $this->submitAction($action, $id, self::FORGED);
        $this->assertNothingChanged($id, $status);

        // La bonne origine, mais sans jeton.
        [$path, $values] = match ($action) {
            'ajouter' => ['/', ['task' => ['title' => 'Pirate']]],
            'modifier' => ["/taches/$id/modifier", ['edit' => ['title' => 'Pirate']]],
            'etat' => ["/taches/$id/etat", ['done' => '1']],
            'supprimer' => ["/taches/$id/supprimer", []],
        };
        $this->client->request('POST', $path, $values, server: self::SAME_ORIGIN);
        $this->assertNothingChanged($id, $status);

        // Un envoi vide est refusé aussi, au lieu de réafficher la page comme si de rien n'était.
        $this->client->request('POST', $path, server: self::SAME_ORIGIN);
        $this->assertNothingChanged($id, $status);
    }

    #[DataProvider('actionsWithoutPage')]
    public function testForgedRequestDoesNotTellWhetherTheTaskExists(string $action): void
    {
        $id = $this->createTask()->getId();
        $this->removeTask($id);

        $this->client->request('POST', "/taches/$id/$action", ['_csrf_token' => 'csrf-token'], server: self::FORGED);

        $this->assertResponseStatusCodeSame(403);
    }

    #[DataProvider('actionsWithoutPage')]
    public function testActionsRefuseGet(string $action): void
    {
        $id = $this->createTask()->getId();

        $this->client->request('GET', "/taches/$id/$action");

        $this->assertResponseStatusCodeSame(405);
        $this->assertNotNull($this->findTask($id));
    }

    #[DataProvider('unreadableIds')]
    public function testUnreadableIdIsNotFound(string $id): void
    {
        foreach ([['GET', 'modifier'], ['POST', 'modifier'], ['POST', 'etat'], ['POST', 'supprimer']] as [$method, $action]) {
            $this->client->request($method, "/taches/$id/$action", ['done' => '1', '_csrf_token' => 'csrf-token'], server: self::SAME_ORIGIN);
            $this->assertResponseStatusCodeSame(404, "$method $action");
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unreadableIds(): iterable
    {
        yield 'zéro' => ['0'];
        yield 'trop grand pour la colonne' => ['2147483648'];
        yield 'trop grand pour PHP' => ['99999999999999999999'];
        yield 'lettre' => ['x'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function add(): iterable
    {
        yield 'ajouter' => ['ajouter'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function actionsOnATask(): iterable
    {
        yield 'modifier' => ['modifier'];
        yield from self::actionsWithoutPage();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function actionsWithoutPage(): iterable
    {
        yield 'etat' => ['etat'];
        yield 'supprimer' => ['supprimer'];
    }

    /**
     * Affiche la page de l'action, puis envoie son formulaire.
     *
     * @param array<string, string> $server
     */
    private function submitAction(string $action, int $id, array $server = [], ?\Closure $beforeSubmit = null): void
    {
        $page = 'modifier' === $action ? "/taches/$id/modifier" : '/';
        $crawler = $this->client->request('GET', $page.self::VIEW);
        [$button, $values] = match ($action) {
            'ajouter' => [$crawler->selectButton('Ajouter'), ['task[title]' => 'Pirate']],
            'modifier' => [$crawler->selectButton('Enregistrer'), ['edit[title]' => 'Pirate']],
            'etat' => [$crawler->filter("#toggle-$id"), []],
            'supprimer' => [$crawler->filter("#delete-$id"), []],
        };

        if (null !== $beforeSubmit) {
            $beforeSubmit();
        }
        $this->client->submit($button->form(), $values, $server);
    }

    private function assertReturnsToTheView(string $message): void
    {
        $this->assertResponseRedirects('/'.self::VIEW, 303);
        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextSame('#status', $message);
    }

    private function assertNothingChanged(int $id, int $status): void
    {
        $this->assertResponseStatusCodeSame($status);
        if (422 === $status) {
            $this->assertSelectorTextContains('.form-errors[role="alert"]', 'Le formulaire a expiré, réessayez.');
        }
        $this->assertCount(1, $this->allTasks());
        $this->assertSame('Acheter du pain', $this->findTask($id)?->getTitle());
        $this->assertFalse($this->findTask($id)->isDone());
    }

    /**
     * @return list<Task>
     */
    private function allTasks(): array
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();

        return $entityManager->getRepository(Task::class)->findAll();
    }

    private function removeTask(int $id): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM '.Task::class.' t WHERE t.id = :id')->execute(['id' => $id]);
        // Sinon Doctrine rendrait encore l'objet gardé en mémoire.
        $entityManager->clear();
    }
}
