<?php

namespace MediaConchBundle\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\Controller;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Route;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Template;
use MediaConchBundle\Lib\Checks\Checks;
use MediaConchBundle\Lib\Checks\Conformance;

/**
 * @Route("/Checks")
 */
class ChecksController extends Controller
{
    /**
     * @Route("", name="checks_home")
     * @Template()
     */
    public function checksAction(Checks $checks)
    {
        return $this->render('@MediaConch/Default/checks.html.twig', [ 'items' => $checks->listChecks() ]);
    }
    
    /**
     * @Route("/{checkId}", name="checks_1")
     * @Template()
     */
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
