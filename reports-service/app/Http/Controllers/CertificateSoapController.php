<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Services\AttendanceServiceClient;
use App\Services\AuthServiceClient;
use Illuminate\Http\Request;

class CertificateSoapController extends Controller
{
    const ENV  = 'http://www.w3.org/2003/05/soap-envelope';
    const AUTH = 'urn:coop-tracker:auth';
    const CERT = 'urn:coop-tracker:certificates';

    // POST /api/soap/certificate
    public function handle(Request $request, AttendanceServiceClient $attendance)
    {
        // 1) Read the Envelope (XML)
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($request->getContent());

        if ($xml === false) {
            return $this->fault('env:Sender', 'The request is not a valid XML SOAP Envelope.', 400);
        }

        $xml->registerXPathNamespace('env', self::ENV);
        $xml->registerXPathNamespace('auth', self::AUTH);
        $xml->registerXPathNamespace('c', self::CERT);

        $token       = $this->first($xml, '//env:Header/auth:Token');
        $placementId = (int) $this->first($xml, '//env:Body/c:GetCertificate/c:PlacementId');

        // 2) Header: who is asking? (checked with Jana's /api/me)
        if ($token === '') {
            return $this->fault('env:Sender', 'Missing auth:Token in the SOAP Header.', 401);
        }

        $auth = AuthServiceClient::withToken($token);

        if (! $auth->me()) {
            return $this->fault('env:Sender', 'Invalid or expired token.', 401);
        }

        // 3) Body: which placement?
        if ($placementId <= 0) {
            return $this->fault('env:Sender', 'Missing c:PlacementId in the SOAP Body.', 400);
        }

        // Jana's service answers only if this user may see the placement (coordinator: all)
        $placement = $auth->placement($placementId);

        if (! $placement) {
            return $this->fault('env:Sender', 'Placement not found, or it is not yours.', 403);
        }

        // 4) A certificate needs a submitted final evaluation
        $evaluation = Evaluation::where('placement_id', $placementId)
            ->where('status', 'submitted')
            ->first();

        if (! $evaluation) {
            return $this->fault('env:Sender', 'No certificate yet: the final evaluation is not submitted.', 404);
        }

        // 5) Approved hours from Lojin's service (still works if her service is down)
        $hours = $attendance->approvedHours($placementId, $token);

        // 6) Build the answer
        $certificate = [
            'CertificateNumber' => 'COOP-' . now()->format('Y') . '-' . str_pad($placementId, 4, '0', STR_PAD_LEFT),
            'StudentName'       => $placement['student_name'],
            'Company'           => $placement['company_name'],
            'StartDate'         => $placement['start_date'],
            'EndDate'           => $placement['end_date'],
            'RequiredWeeks'     => $placement['required_weeks'],
            'ApprovedHours'     => $hours === null ? 'unavailable' : $hours,
            'EvaluationTotal'   => $evaluation->total . ' / 25',
            'IssuedAt'          => now()->toDateString(),
            'Issuer'            => 'Coop Tracker - Reports and Evaluation Service',
        ];

        $fields = '';
        foreach ($certificate as $name => $value) {
            $fields .= "        <c:{$name}>" . e($value) . "</c:{$name}>\n";
        }

        $body = "    <c:GetCertificateResponse>\n      <c:Certificate>\n{$fields}      </c:Certificate>\n    </c:GetCertificateResponse>";

        return $this->envelope($body, 200);
    }

    /** First match of an XPath query as text, or '' */
    private function first(\SimpleXMLElement $xml, string $path): string
    {
        $found = $xml->xpath($path);

        return $found ? trim((string) $found[0]) : '';
    }

    /** SOAP Fault: the error part of a SOAP Body (slide 23) */
    private function fault(string $code, string $reason, int $status)
    {
        $body = "    <env:Fault>\n"
              . "      <env:Code><env:Value>{$code}</env:Value></env:Code>\n"
              . "      <env:Reason><env:Text xml:lang=\"en\">" . e($reason) . "</env:Text></env:Reason>\n"
              . "    </env:Fault>";

        return $this->envelope($body, $status);
    }

    /** Wrap a Body in the SOAP Envelope and send it as application/soap+xml */
    private function envelope(string $body, int $status)
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
             . '<env:Envelope xmlns:env="' . self::ENV . '" xmlns:c="' . self::CERT . '">' . "\n"
             . "  <env:Body>\n{$body}\n  </env:Body>\n"
             . '</env:Envelope>';

        return response($xml, $status)->header('Content-Type', 'application/soap+xml; charset=utf-8');
    }
}