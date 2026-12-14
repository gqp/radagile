<?php

// Details shown on the Privacy Policy and Terms of Service pages
// (resources/views/legal). Fill these in (here or in .env) before launch;
// the bracketed defaults are placeholders, and both pages should be
// reviewed by a lawyer.

return [
    'company' => env('LEGAL_COMPANY', '[Company legal name]'),
    'contact_email' => env('LEGAL_CONTACT_EMAIL', '[contact email]'),
    // Optional: the line is left off the pages when empty.
    'mailing_address' => env('LEGAL_MAILING_ADDRESS', ''),
    'governing_law' => env('LEGAL_GOVERNING_LAW', '[State/Country]'),
    'effective_date' => env('LEGAL_EFFECTIVE_DATE', '[Effective date]'),
];
