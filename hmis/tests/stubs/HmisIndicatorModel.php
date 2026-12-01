<?php
// Test stub: every indicator gets distinct figures so a wrong mapping shows up.
final class HmisIndicatorModel
{
    public function __construct(private PDO $db) {}
    public function getFormCounts(string $from, string $to): array
    {
        $names = ['Intestinal parasites','Snake bite','Pneumonia','Bronchitis','Malnutrition','HIV/AIDS related opportunistic Infection',
            'Gastritis and duodenitis','Scabies (Crusted or classic scabies)','Tungiasis/ Jigger Disease (amavunja)','Skin Diseases','Abscesses',
            'Anemia','Viral hepatitis B, C Chronic','Diseases of Urinary tract system','Bone and Joint Diseases, other than fractures',
            'Bone and Joint Fractures','Physical traumas, other than fractures','Sepsis','Goitre','Gynecological problems',
            'Allergic Conjunctivitis','Infectious Conjunctivitis','Eye problem other','Other ear diseases','Dental caries','Periodontal disease',
            'Other Teeth and oro-buccal cavity diseases','All fever cases received/ tous les cas de fièvre reçus',
            'Simple Malaria not in Pregnancy (exclude post-partum)','Simple Malaria in Pregnancy','Simple Malaria in post-partum (42 days after delivery)',
            'Simple Malaria with Minor Digestive Symptoms (not in Pregnancy)','Simple Malaria with Minor Digestive Symptoms in Pregnancy',
            'Simple Malaria with Minor Digestive Symptoms in post-partum (within 42 days after delivery)','Simple malaria',
            'Severe Malaria Referred to Hospital/ Paludisme severe référés à l’hopital','Road traffic injuries','burns','Other injuries','Diarrhea diseases'];
        $out = [];
        foreach ($names as $i => $n) {
            $b = ($i + 1) * 100;   // indicator i: m_0_4 = b+1, m_5_19 = b+2 ... f_40 = b+8
            $c = ['m_0_4' => $b + 1, 'm_5_19' => $b + 2, 'm_20_39' => $b + 3, 'm_40' => $b + 4, 'f_0_4' => $b + 5, 'f_5_19' => $b + 6, 'f_20_39' => $b + 7, 'f_40' => $b + 8];
            $c['u5_m'] = $c['m_0_4']; $c['u5_f'] = $c['f_0_4'];
            $c['o5_m'] = $c['m_5_19'] + $c['m_20_39'] + $c['m_40']; $c['o5_f'] = $c['f_5_19'] + $c['f_20_39'] + $c['f_40'];
            $c['u5'] = $c['u5_m'] + $c['u5_f']; $c['o5'] = $c['o5_m'] + $c['o5_f'];
            $c['a0_19_m'] = $c['m_0_4'] + $c['m_5_19']; $c['a0_19_f'] = $c['f_0_4'] + $c['f_5_19'];
            $c['a20_39_m'] = $c['m_20_39']; $c['a20_39_f'] = $c['f_20_39']; $c['a40_m'] = $c['m_40']; $c['a40_f'] = $c['f_40'];
            $out[$n] = $c;
        }
        return $out;
    }
}
