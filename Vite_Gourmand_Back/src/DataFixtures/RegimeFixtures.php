<?php

namespace App\DataFixtures;

use App\Entity\Regime;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class RegimeFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $regime = new Regime();
        $regime->setLibelle("Classique");
        $manager->persist($regime);
        $this->addReference('regime-classique', $regime);

        $regime = new Regime();
        $regime->setLibelle("Végétarien");
        $manager->persist($regime);
        $this->addReference('regime-vegetarien', $regime);

        $regime = new Regime();
        $regime->setLibelle("Végan");
        $manager->persist($regime);
        $this->addReference('regime-vegan', $regime);

        $manager->flush();
    }
}
