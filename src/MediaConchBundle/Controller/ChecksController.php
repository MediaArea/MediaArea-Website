<?php

namespace MediaConchBundle\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bridge\Twig\Attribute\Template;
use MediaConchBundle\Lib\Checks\Checks;
use MediaConchBundle\Lib\Checks\Conformance;

#[Route('/Checks')]
class ChecksController extends AbstractController
{
    #[Route('', name: 'checks_home')]
    #[Template('@MediaConch/Checks/checks.html.twig')]
    public function checksAction(Checks $checks)
    {
        return $this->render('@MediaConch/Default/checks.html.twig', [ 'items' => $checks->listChecks() ]);
    }
    
    #[Route('/{checkId}', name: 'checks_1')]
    #[Template('@MediaConch/Checks/checks1.html.twig')]
    public function checks1Action($checkId, Checks $checks)
    {
        header('X-Robots-Tag: none');

        // Check of the former database: its page is the one of the message of the catalog checking the same thing
        $identifiers = ctype_digit((string) $checkId) ? (new Conformance())->legacyIdentifiers((int) $checkId) : [];
        if (!empty($identifiers)) {
            return $this->redirectToRoute('checks_1', [ 'checkId' => $identifiers[0] ], 301);
        }

        $items = $checks->listCheckInfo($checkId);
        if (!$items) {
            throw $this->createNotFoundException('The check is not found in our database');
        }
        return $this->render('@MediaConch/Default/checks.html.twig', [ 'items' => $items ]);
    }
}
