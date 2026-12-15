<?php

/*
AI Declaration:

AI contribution: 30%
Independent contribution: 70%

AI provided limited assistance with writing and correcting parts of the
contact page code.

I independently decided what contact information to display, provided
the page requirements, reviewed the code and tested the page.
*/

require_once __DIR__ . '/core/contact_config.php';

$pageTitle = "Contact Us | Nifa's Délices";

$whatsappMessage = "Hello Nifa's Délices, I would like to make an enquiry about your products.";

require_once __DIR__ . '/views/header.php';
?>

<main class="contact-page">

    <section class="contact-hero">
        <div class="container">
            <span class="eyebrow">WE WOULD LOVE TO HEAR FROM YOU</span>
            <h1>Let's get in touch.</h1>
            <p>
                Have a question about our cakes, pastries or orders?
                Send us a message and we will be happy to assist you.
            </p>
        </div>
    </section>

    <section class="contact-content container">

        <div class="contact-card">
            <div class="contact-icon">☎</div>
            <h2>Talk to Us</h2>
            <p>
                For enquiries, product information and order assistance,
                reach us directly through WhatsApp.
            </p>

            <p class="contact-detail">
                <?= e(BUSINESS_WHATSAPP_DISPLAY) ?>
            </p>

            <a
                href="<?= e(get_business_whatsapp_link($whatsappMessage)) ?>"
                class="btn btn-primary"
                target="_blank"
                rel="noopener noreferrer"
            >
                Chat with Us on WhatsApp
            </a>
        </div>

        <div class="contact-card">
            <div class="contact-icon">♡</div>
            <h2>Custom Cake Enquiries</h2>
            <p>
                Have a special cake design in mind?
                Submit a custom cake request with your preferred design
                and details. We will review it and contact you.
            </p>

            <a href="custom-cake.php" class="btn btn-outline">
                Request a Custom Cake
            </a>
        </div>

        <div class="contact-location">
            <span class="eyebrow">WHERE WE OPERATE</span>
            <h2>Niamey, Niger</h2>
            <p>
                Nifa's Délices is a home-based pastry business serving
                customers in Niamey, Niger.
            </p>
        </div>

    </section>

</main>

<?php require_once __DIR__ . '/views/footer.php'; ?>
