<?php
require __DIR__.'/vendor/autoload.php';

use App\Kernel;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

(new Dotenv())->bootEnv(__DIR__.'/.env');

$kernel = new Kernel($_SERVER['APP_ENV'], (bool) $_SERVER['APP_DEBUG']);
$kernel->boot();

$container = $kernel->getContainer();
$boissonRepo = $container->get('doctrine')->getRepository(\App\Entity\Boisson::class);

$boissons = $boissonRepo->findAll();
foreach ($boissons as $b) {
    echo "ID: " . $b->getId() . " | Name: '" . $b->getName() . "'\n";
}
