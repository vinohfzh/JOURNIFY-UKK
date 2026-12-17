<?php

/*
|--------------------------------------------------------------------------
| Journal reference data
|--------------------------------------------------------------------------
|
| PHASE 3 — decision record.
|
| The design draws Kelas, Mata pelajaran and Jam ke-/sesi as selects, but the
| blueprint never specifies a master-data source for them ("jadwal mengajar"
| is listed as TBD). The brief forbids inventing master data, so these lists
| are intentionally EMPTY: no school class, subject or session is assumed.
|
| NEEDS DECISION — the real school master data (classes, subjects and a
| teaching schedule owned by Tata Usaha/Kurikulum) has not been handed over.
| Until it is, the lists stay empty and the journal form reports that the
| reference data is not configured yet. Do NOT fill these with sample values:
| they would look like real school data and would be saved into journals.
|
| When the blueprint defines the source, populate these keys from it (or swap
| the reads for a query). Nothing else in the code has to change: the form
| reads these keys, the Form Request validates against them, and the history
| class filter reads the same list.
|
*/

return [

    // "Kelas" — the select options for the journal form. Empty until configured.
    'classes' => [],

    // "Mata pelajaran" — the select options for the journal form.
    'subjects' => [],

    /*
     | "Jam ke- / sesi". The design uses a fixed pairing ("Jam ke-1–2") per
     | teaching session, so the options are the sessions themselves.
     */
    'sessions' => [],

    /*
     | Attachment limits. The design's own copy calls 5 MB a provisional number
     | ("Batas 5 MB & jenis file … SEMENTARA — menunggu keputusan TBD-5"), so it
     | is kept as the working limit and flagged in the report rather than
     | treated as a final business rule.
     */
    'attachments' => [
        'max_kb' => 5 * 1024,
        'mimes' => ['jpg', 'jpeg', 'png', 'pdf', 'mp4', 'mov'],
    ],
];