<?php

namespace App\DataFixtures;

use App\Entity\Menu;
use App\Entity\Regime;
use App\Entity\Theme;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;

class MenuFixtures extends Fixture implements DependentFixtureInterface
{
    public function getDependencies(): array
    {
        return [
            RegimeFixtures::class,
            ThemeFixtures::class,
        ];
    }
    public function load(ObjectManager $manager): void
    {
        $regimeClassique = $this->getReference('regime-classique', Regime::class);
        $regimeVegetarien = $this->getReference('regime-vegetarien', Regime::class);
        $themeClassique = $this->getReference('theme-classique', Theme::class);
        $themeEvenement = $this->getReference('theme-evenement', Theme::class);

        $menuTraditionnel = new Menu();
        $menuTraditionnel->setTitre('Menu traditionnel');
        $menuTraditionnel->setNombrePersonneMinimum(6);
        $menuTraditionnel->setPrixParPersonne(20.00);
        $menuTraditionnel->setDescription("Menu traditionnel de test");
        $menuTraditionnel->setQuantiteRestante(50);
        $menuTraditionnel->setRegime($regimeClassique);
        $menuTraditionnel->setTheme($themeClassique);
        $manager->persist($menuTraditionnel);
        $this->addReference("menu-traditionnel", $menuTraditionnel);

        $menuVegetarien = new Menu();
        $menuVegetarien->setTitre('Menu végétarien');
        $menuVegetarien->setNombrePersonneMinimum(4);
        $menuVegetarien->setPrixParPersonne(25.00);
        $menuVegetarien->setDescription("Menu végétarien de test");
        $menuVegetarien->setQuantiteRestante(30);
        $menuVegetarien->setRegime($regimeVegetarien);
        $menuVegetarien->setTheme($themeEvenement);
        $manager->persist($menuVegetarien);
        $this->addReference("menu-vegetarien", $menuVegetarien);

        $manager->flush();
    }
}
