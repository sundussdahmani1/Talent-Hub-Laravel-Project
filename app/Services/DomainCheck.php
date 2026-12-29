<?php

namespace App\Services;

/** Vérifie que le domaine d'envoi des e-mails est authentifié : SPF, DKIM et DMARC. */
class DomainCheck
{
    /** @return array<int,array{label:string,ok:bool,detail:string}> */
    public function run(string $email, ?string $dkimSelector): array
    {
        $domain = strtolower(substr(strrchr($email, '@') ?: '', 1));
        if ($domain === '') {
            return [];
        }

        $spf = $this->txt($domain, 'v=spf1');
        $dmarc = $this->txt('_dmarc.'.$domain, 'v=DMARC1');
        $results = [
            ['label' => 'SPF', 'ok' => (bool) $spf, 'detail' => $spf ?: __('Aucun enregistrement SPF trouvé pour :d.', ['d' => $domain])],
            ['label' => 'DMARC', 'ok' => (bool) $dmarc, 'detail' => $dmarc ?: __('Aucun enregistrement DMARC trouvé pour :d.', ['d' => $domain])],
        ];

        if ($dkimSelector) {
            $host = $dkimSelector.'._domainkey.'.$domain;
            $dkim = $this->txt($host, 'v=DKIM1');
            $results[] = ['label' => 'DKIM', 'ok' => (bool) $dkim, 'detail' => $dkim ? __('Clé publique trouvée pour le sélecteur :s.', ['s' => $dkimSelector]) : __('Aucune clé trouvée à :h.', ['h' => $host])];
        } else {
            $results[] = ['label' => 'DKIM', 'ok' => false, 'detail' => __('Renseignez le sélecteur DKIM de votre fournisseur d\'envoi pour le vérifier.')];
        }

        return $results;
    }

    private function txt(string $host, string $prefix): ?string
    {
        $records = @dns_get_record($host, DNS_TXT) ?: [];
        foreach ($records as $record) {
            $text = $record['txt'] ?? implode('', $record['entries'] ?? []);
            if (stripos($text, $prefix) === 0) {
                return $text;
            }
        }

        return null;
    }
}
