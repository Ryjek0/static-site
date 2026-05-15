<?php
namespace App\Controller;

use App\Service\LangGet;
use GuzzleHttp\Exception\GuzzleException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\Attribute\Route;

class LangGetController extends AbstractController{

    #[Route('/langget/{lan}', name: 'langget')]
    public function get(LangGet $langGet, string $lan, KernelInterface $kernel) : Response
    {

        $langGet->configure(25,$lan);
        try {
            $langGet->takeLangs();
            $this->clearCache($kernel);
        } catch (\Exception|GuzzleException $exception) {

        }


        return new Response("ok");
    }

    private function clearCache(KernelInterface $kernel)
    {
        $fs = new Filesystem();
        $translationCacheDir = $kernel->getCacheDir() . '/translations';

        if ($fs->exists($translationCacheDir)) {
            $fs->remove($translationCacheDir);
        }
    }
}