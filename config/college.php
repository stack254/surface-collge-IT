<?php

return [
    'contact_email' => 'surfaceenterprises@gmail.com',
    'contact_phone' => '+254100474904',
    'sample_testimonials' => [
        ['name' => 'Grace M.', 'course' => 'Computer packages', 'rating' => 5, 'image' => 'testimonial-grace.webp', 'quote' => 'I used to ask for help with even a simple spreadsheet. Practising with a budget I understood made the steps click. Now I know where to start and what to try next.'],
        ['name' => 'Brian K.', 'course' => 'Web development', 'rating' => 5, 'image' => 'testimonial-brian.webp', 'quote' => 'Seeing my first page open in a browser was the moment it started making sense. I could change something, see the result, and understand why it worked.'],
        ['name' => 'Faith W.', 'course' => 'Graphic design', 'rating' => 4, 'image' => 'testimonial-faith.webp', 'quote' => 'I came in with ideas but wasn’t sure how to put them together. Designing a poster from a brief helped me think about layout, colour, and the message as one piece.'],
    ],
    'demo' => env('COLLEGE_DEMO', true),
    'whatsapp' => env('COLLEGE_WHATSAPP'),
];
