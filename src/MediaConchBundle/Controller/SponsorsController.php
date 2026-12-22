<?php

namespace MediaConchBundle\Controller;

use MediaConchBundle\Lib\Checks\Conformance;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Sponsors of the development of the checks.
 */
#[Route('/ChecksSponsors')]
class SponsorsController extends AbstractController
{
    #[Route('', name: 'sponsors_home')]
    public function sponsorsAction()
    {
        return $this->render('@MediaConch/Default/checks.html.twig', [ 'items' => (new Conformance())->listSponsors() ]);
    }

    #[Route('/{sponsorId}', name: 'sponsors_1')]
    public function sponsor1Action($sponsorId)
    {
        $items = (new Conformance())->listSponsorInfo($sponsorId);
        if (!$items) {
            throw $this->createNotFoundException('The sponsor is not found in our database');
        }

        return $this->render('@MediaConch/Default/checks.html.twig', [ 'items' => $items ]);
    }
}
