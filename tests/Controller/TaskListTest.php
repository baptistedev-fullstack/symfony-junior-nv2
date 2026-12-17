<?php

namespace App\Tests\Controller;

use App\Tests\TaskTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

class TaskListTest extends WebTestCase
{
    use TaskTrait;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testListShowsTasksAndCount(): void
    {
        $todo = $this->createTask('Acheter du pain', done: false, createdAt: '2026-12-17 10:00')->getId();
        $done = $this->createTask('Arroser les plantes', done: true, createdAt: '2026-12-17 09:00')->getId();

        $crawler = $this->client->request('GET', '/');

        $this->assertResponseIsSuccessful();
        $this->assertSame(['Acheter du pain', 'Arroser les plantes'], $this->titles($crawler));
        $this->assertSelectorTextSame('#todo-count', '1 tâche à faire');
        $this->assertSelectorExists('#new-task');
        $this->assertSelectorExists('#list-title[tabindex="-1"]');
        $this->assertSelectorExists('#status[role="status"]');

        foreach ([$todo => 'false', $done => 'true'] as $id => $checked) {
            $this->assertSelectorExists("#tasks #task-$id #toggle-{$id}[role=\"checkbox\"][aria-checked=\"$checked\"]");
        }
        // Lu hors de la ligne, chaque nom dit encore de quelle tâche il s'agit.
        $this->assertSelectorTextSame("#task-$todo #edit-$todo", 'Modifier la tâche « Acheter du pain »');
        $this->assertSelectorTextSame("#task-$todo #delete-$todo", 'Supprimer la tâche « Acheter du pain »');
    }

    public function testEmptyListSaysSo(): void
    {
        $this->createTask(done: false);

        $this->client->request('GET', '/?etat=terminees');

        $this->assertSelectorTextContains('#tasks', 'Aucune tâche ici.');
        // Le compteur porte sur toute la liste, quel que soit le filtre.
        $this->assertSelectorTextSame('#todo-count', '1 tâche à faire');
    }

    #[DataProvider('counts')]
    public function testCountIsWrittenInFrench(int $todo, string $text): void
    {
        $this->createTask(done: true);
        for ($i = 0; $i < $todo; ++$i) {
            $this->createTask();
        }

        $this->client->request('GET', '/');

        $this->assertSelectorTextSame('#todo-count', $text);
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function counts(): iterable
    {
        yield 'aucune' => [0, 'Rien à faire'];
        yield 'une' => [1, '1 tâche à faire'];
        yield 'plusieurs' => [3, '3 tâches à faire'];
    }

    /**
     * @param list<string> $titles
     */
    #[DataProvider('views')]
    public function testFilterAndSort(string $query, array $titles): void
    {
        $this->createTask('Arroser', done: false, createdAt: '2026-12-17 08:00');
        $this->createTask('Épinards', done: true, createdAt: '2026-12-17 09:00');
        $this->createTask('Pain', done: false, createdAt: '2026-12-17 10:00');
        $this->createTask('Laver', done: true, createdAt: '2026-12-17 11:00');

        $crawler = $this->client->request('GET', '/'.$query);

        $this->assertResponseIsSuccessful();
        $this->assertSame($titles, $this->titles($crawler));
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function views(): iterable
    {
        yield 'toutes, récentes' => ['?etat=toutes&tri=recentes', ['Laver', 'Pain', 'Épinards', 'Arroser']];
        yield 'toutes, par titre' => ['?etat=toutes&tri=titre', ['Arroser', 'Épinards', 'Laver', 'Pain']];
        yield 'à faire, récentes' => ['?etat=a-faire&tri=recentes', ['Pain', 'Arroser']];
        yield 'à faire, par titre' => ['?etat=a-faire&tri=titre', ['Arroser', 'Pain']];
        yield 'terminées, récentes' => ['?etat=terminees&tri=recentes', ['Laver', 'Épinards']];
        yield 'terminées, par titre' => ['?etat=terminees&tri=titre', ['Épinards', 'Laver']];
    }

    #[DataProvider('unknownViews')]
    public function testUnknownFilterOrSortIsNotFound(string $query): void
    {
        $this->client->request('GET', '/'.$query);

        $this->assertResponseStatusCodeSame(404);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unknownViews(): iterable
    {
        yield 'état inconnu' => ['?etat=x'];
        yield 'tri inconnu' => ['?tri=x'];
        yield 'état vide' => ['?etat='];
        yield 'état en tableau' => ['?etat[]=toutes'];
    }

    public function testEveryLinkAndFormKeepsTheFilterAndTheSort(): void
    {
        $id = $this->createTask()->getId();
        $current = ['etat' => 'a-faire', 'tri' => 'titre'];

        foreach (['/', "/taches/$id/modifier"] as $path) {
            $crawler = $this->client->request('GET', $path.'?'.http_build_query($current));

            $urls = [...$crawler->filter('a')->extract(['href']), ...$crawler->filter('form')->extract(['action'])];
            $this->assertNotEmpty($urls);
            foreach ($urls as $url) {
                parse_str((string) parse_url($url, \PHP_URL_QUERY), $query);
                $this->assertSame(['etat', 'tri'], array_keys($query), $url);
                // Un lien de filtre ou de tri ne change qu'une des deux valeurs.
                $this->assertLessThanOrEqual(1, \count(array_diff_assoc($query, $current)), $url);
            }
            foreach ($crawler->filter('form')->extract(['action']) as $url) {
                $this->assertStringEndsWith('?etat=a-faire&tri=titre', $url);
            }
        }
        $this->assertSame('/?etat=a-faire&tri=titre', $crawler->selectLink('Annuler')->attr('href'));
    }

    public function testActiveFilterAndSortAreAnnounced(): void
    {
        $crawler = $this->client->request('GET', '/');
        $this->assertSame(['Toutes', 'Les plus récentes'], $this->activeLinks($crawler));

        $crawler = $this->client->click($crawler->selectLink('À faire')->link());
        $this->assertSame(['À faire', 'Les plus récentes'], $this->activeLinks($crawler));

        $crawler = $this->client->click($crawler->selectLink('Par titre')->link());
        $this->assertSame(['À faire', 'Par titre'], $this->activeLinks($crawler));
    }

    /**
     * Les balises <script> sont permises : elles peuvent améliorer la page, mais rien ne doit dépendre d'elles.
     */
    public function testPageWorksWithoutAnyScript(): void
    {
        $id = $this->createTask()->getId();

        foreach (['/' => 3, "/taches/$id/modifier" => 1] as $url => $buttonCount) {
            $crawler = $this->client->request('GET', $url);

            $buttons = $crawler->filter('main button');
            $this->assertCount($buttonCount, $buttons, $url);
            $buttons->each(function (Crawler $button): void {
                $this->assertSame('post', strtolower((string) $button->closest('form')?->attr('method')), $button->outerHtml());
                $this->assertSame('submit', $button->attr('type', 'submit'), $button->outerHtml());
            });

            foreach ($crawler->filter('a')->extract(['href']) as $href) {
                $this->assertStringStartsWith('/', $href);
            }

            foreach ($crawler->filter('*') as $element) {
                foreach ($element->attributes as $attribute) {
                    $this->assertStringStartsNotWith('on', $attribute->name);
                }
            }
        }
    }

    /**
     * @return list<string>
     */
    private function titles(Crawler $crawler): array
    {
        return $crawler->filter('#tasks [role="checkbox"]')->each(static fn (Crawler $node): string => $node->text());
    }

    /**
     * @return list<string>
     */
    private function activeLinks(Crawler $crawler): array
    {
        return $crawler->filter('a[aria-current="true"]')->each(static fn (Crawler $node): string => $node->text());
    }
}
