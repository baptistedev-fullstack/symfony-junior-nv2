<?php

namespace App\Tests\Config;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DomCrawler\Crawler;

class AssetConfigTest extends WebTestCase
{
    public function testImportmapHasIntegrityForEveryLocalScript(): void
    {
        $importmap = $this->importmap($this->homepage());

        $scripts = array_filter($importmap['imports'], static fn (string $url): bool => str_ends_with($url, '.js'));
        foreach (['app', '@hotwired/turbo', '@hotwired/stimulus'] as $name) {
            $this->assertArrayHasKey($name, $scripts);
        }
        foreach ($scripts as $name => $url) {
            $this->assertStringStartsWith('sha384-', $importmap['integrity'][$url] ?? '', $name);
        }
    }

    public function testNoScriptComesFromAnotherSite(): void
    {
        $crawler = $this->homepage();

        $urls = [
            // « data: » : AssetMapper remplace ainsi les feuilles de style, déjà chargées par une balise <link>.
            ...array_filter($this->importmap($crawler)['imports'], static fn (string $url): bool => 'data:application/javascript,' !== $url),
            ...$crawler->filter('script[src]')->extract(['src']),
            ...$crawler->filter('link[rel="modulepreload"], link[rel="stylesheet"]')->extract(['href']),
        ];
        $this->assertNotEmpty($urls);
        foreach ($urls as $url) {
            $this->assertMatchesRegularExpression('#^/[^/]#', $url);
        }
        // Le script de secours des anciens navigateurs est chargé par un script écrit dans la page.
        $this->assertStringNotContainsString('jspm', $crawler->html());
    }

    public function testUpdatesWaitOneWeek(): void
    {
        $command = new CommandTester((new Application(static::bootKernel()))->find('debug:config'));

        $command->execute(['name' => 'asset_mapper', 'path' => 'minimum_release_age']);

        $command->assertCommandIsSuccessful();
        $this->assertMatchesRegularExpression('/^604800$/m', $command->getDisplay());
    }

    /**
     * Avec debug, Symfony relit la configuration si elle a changé : sinon, le test lirait un ancien cache de production.
     */
    public function testBrokenImportStopsTheProductionBuild(): void
    {
        $kernel = static::bootKernel(['environment' => 'prod', 'debug' => true]);
        $command = new CommandTester((new Application($kernel))->find('debug:config'));

        $command->execute(['name' => 'asset_mapper', 'path' => 'missing_import_mode']);

        $command->assertCommandIsSuccessful();
        $this->assertMatchesRegularExpression('/^strict$/m', $command->getDisplay());
    }

    /**
     * Le script de la recette Stimulus ajoute un second contrôle, que Symfony exige ensuite pendant toute la session :
     * dès que les scripts ne se chargent plus, chaque envoi serait refusé.
     */
    public function testCsrfCheckDoesNotDependOnAScript(): void
    {
        $importmap = $this->importmap($this->homepage());

        $this->assertSame([], preg_grep('/csrf/', array_keys($importmap['imports'])));
    }

    private function homepage(): Crawler
    {
        return static::createClient()->request('GET', '/');
    }

    /**
     * @return array{imports: array<string, string>, integrity?: array<string, string>}
     */
    private function importmap(Crawler $crawler): array
    {
        return json_decode($crawler->filter('script[type="importmap"]')->text(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
