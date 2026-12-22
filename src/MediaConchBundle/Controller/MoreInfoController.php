<?php

namespace MediaConchBundle\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use MediaConchBundle\Lib\Checks\Checks;

#[Route('/MoreInfo')]
class MoreInfoController extends AbstractController
{
    // Maximum size of a decompressed report, against decompression bombs
    const MAX_REPORT_SIZE = 16 * 1024 * 1024;

    /**
     * The report comes from:
     * - GET ?mi=<JSON> (legacy links, limited by the maximum URL length of the server)
     * - GET ?miz=<base64url(raw deflate(JSON))> (compressed)
     * - POST mi or miz, sent by the page script when the report is in the URL fragment
     *   (#mi=... or #miz=...), which is not sent to the server so has no length limit
     */
    #[Route('', name: 'moreinfo_home', methods: ['GET', 'POST'])]
    public function analyzeAction(Request $request, Checks $checks)
    {
        $source = $request->isMethod('POST') ? $request->request : $request->query;
        $report = $this->getReport($source->get('miz'), $source->get('mi'));

        if ($request->isMethod('POST')) {
            $response = $this->render('@MediaConch/Default/moreInfoItems.html.twig', [
                'items' => $checks->analyzeMediaInfoReport($report),
            ]);
        } else {
            $response = $this->render('@MediaConch/Default/moreInfo.html.twig', [
                'items' => null === $report ? null : $checks->analyzeMediaInfoReport($report),
            ]);
        }

        $response->headers->set('X-Robots-Tag', 'none');
        // Do not send the report to other pages and resources in the Referer header
        $response->headers->set('Referrer-Policy', 'origin');

        return $response;
    }

    /**
     * @SuppressWarnings(PHPMD.ErrorControlOperator)
     */
    private function getReport($compressed, $plain)
    {
        if (null !== $compressed) {
            $deflated = base64_decode(strtr($compressed, '-_', '+/'), true);
            $report = false === $deflated ? false : @gzinflate($deflated, self::MAX_REPORT_SIZE);
            if (false === $report) {
                throw new BadRequestHttpException('Invalid compressed report');
            }

            return $report;
        }

        return $plain;
    }
}
