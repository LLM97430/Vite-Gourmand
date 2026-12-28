<?php

namespace App\DataFixtures;

use App\Entity\Theme;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class ThemeFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $theme = new Theme();
        $theme->setLibelle("Classique");
        $manager->persist($theme);
        $this->addReference('theme-classique', $theme);

        $theme = new Theme();
        $theme->setLibelle("Noël");
        $manager->persist($theme);
        $this->addReference('theme-noel', $theme);

        $theme = new Theme();
        $theme->setLibelle("Pâques");
        $manager->persist($theme);
        $this->addReference('theme-paques', $theme);

        $theme = new Theme();
        $theme->setLibelle("Evénément");
        $manager->persist($theme);
        $this->addReference('theme-evenement', $theme);

        $manager->flush();
    }
}
