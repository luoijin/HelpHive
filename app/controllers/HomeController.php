<?php
declare(strict_types=1);

final class HomeController
{
    /** GET / — Guest & Authenticated users. */
    public function index(): void
    {
        if ((Auth::user()['role'] ?? '') === Auth::ADMIN) {
            redirect('/admin/dashboard');
        }
        view('home/index', [
            'title' => 'HelpHive — Be a Little Buzz of Hope',
        ]);
    }

    /** GET /about — About HelpHive. */
    public function about(): void
    {
        view('about/index', [
            'title' => 'About HelpHive — Community Volunteering Platform',
        ]);
    }

    /** GET /faqs — Frequently Asked Questions. */
    public function faqs(): void
    {
        view('faqs/index', [
            'title' => 'Frequently Asked Questions — HelpHive',
        ]);
    }

    /** GET /contact — Contact HelpHive Support. */
    public function contact(): void
    {
        view('contact/index', [
            'title' => 'Contact Us — HelpHive',
        ]);
    }

    /** POST /contact — Submit Contact Form. */
    public function submitContact(): void
    {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if ($name === '' || $email === '' || $message === '') {
            Flash::error('Please fill in all required fields (Name, Email, and Message).');
            redirect('/contact');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Flash::error('Please enter a valid email address.');
            redirect('/contact');
        }

        // HelpHive support inbox receipt simulation / notification logging
        error_log(sprintf(
            '[HelpHive Contact Form] From: %s <%s> | Subject: %s | Message: %s',
            $name,
            $email,
            $subject !== '' ? $subject : 'General Inquiry',
            $message
        ));

        Flash::success('Thank you for reaching out to HelpHive! Your message has been received. Our team will get back to you shortly.');
        redirect('/contact');
    }
}
