<?php
declare(strict_types=1);

/** Public information pages and the contact form. */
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

    /** GET /terms. */
    public function terms(): void
    {
        view('legal/terms', ['title' => 'Terms — HelpHive']);
    }

    /** GET /privacy. */
    public function privacy(): void
    {
        view('legal/privacy', ['title' => 'Privacy Policy — HelpHive']);
    }

    /** POST /contact — Submit Contact Form. */
    public function submitContact(): void
    {
        $fields = [];
        foreach (['name', 'email', 'subject', 'message'] as $key) {
            $fields[$key] = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
        }
        $_SESSION['contact_old'] = $fields;
        $subjects = ['General Inquiry', 'Volunteer Support', 'Organization Partnership', 'Technical Support', 'Community Feedback'];
        if ($fields['name'] === '' || mb_strlen($fields['name']) > 120 ||
            !filter_var($fields['email'], FILTER_VALIDATE_EMAIL) || strlen($fields['email']) > 190 ||
            !in_array($fields['subject'], $subjects, true) ||
            $fields['message'] === '' || mb_strlen($fields['message']) > 5000) {
            Flash::error('Enter a name, valid email, subject and message of up to 5,000 characters.');
            redirect('/contact');
        }
        try {
            (new ContactMessageModel(Database::connection()))->create(
                Auth::id(), $fields['name'], $fields['email'], $fields['subject'], $fields['message']
            );
        } catch (PDOException $error) {
            error_log('Contact message failed: ' . $error->getMessage());
            Flash::error('Your message could not be sent. Please try again.');
            redirect('/contact');
        }
        unset($_SESSION['contact_old']);
        Flash::success('Your message has been received.');
        redirect('/contact');
    }
}
