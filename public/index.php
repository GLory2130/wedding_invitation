<?php

declare(strict_types=1);

use App\Core\Database;
use function App\Core\app_url;
use function App\Core\config;
use function App\Core\current_user;
use function App\Core\e;
use function App\Core\flash;
use function App\Core\generate_invitation_pdf;
use function App\Core\invitation_templates;
use function App\Core\redirect;
use function App\Core\require_admin;
use function App\Core\require_login;
use function App\Core\resolve_invitation_template;
use function App\Core\send_email_invitation;
use function App\Core\send_sms_invitation;

session_start();

if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

require_once __DIR__ . '/../app/Core/Helpers.php';
require_once __DIR__ . '/../app/Core/Database.php';

$config = config();
$pdo = Database::connection($config);
$route = $_GET['r'] ?? 'home';

try {
    $pdo->exec("ALTER TABLE weddings ADD COLUMN card_template VARCHAR(40) DEFAULT 'classic' AFTER font_family");
} catch (Throwable $exception) {
    // Column likely already exists.
}

function render(string $view, array $data = []): void
{
    extract($data);
    require __DIR__ . '/../app/views/layout.php';
}

function ensure_csrf(): string
{
    if (!isset($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function validate_csrf(): void
{
    if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? '')) {
        $_SESSION['flash_error'] = 'Invalid request token. Please try again.';
        redirect('dashboard');
    }
}

if ($route === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $email === '' || strlen($password) < 6) {
        $_SESSION['flash_error'] = 'Provide valid details. Password must be at least 6 characters.';
        redirect('register');
    }

    $exists = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $exists->execute([$email]);
    if ($exists->fetch()) {
        $_SESSION['flash_error'] = 'Email already exists.';
        redirect('register');
    }

    $insert = $pdo->prepare('INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, "couple", NOW())');
    $insert->execute([$name, $email, password_hash($password, PASSWORD_BCRYPT)]);
    $_SESSION['flash_success'] = 'Account created successfully. Please sign in.';
    redirect('login');
}

if ($route === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        $_SESSION['flash_error'] = 'Invalid email or password.';
        redirect('login');
    }

    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];
    $_SESSION['flash_success'] = 'Welcome back, ' . $user['name'] . '!';
    redirect('dashboard');
}

if ($route === 'logout') {
    session_destroy();
    session_start();
    $_SESSION['flash_success'] = 'You have been signed out.';
    redirect('home');
}

if ($route === 'wedding.save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    validate_csrf();

    $userId = (int) current_user()['id'];
    $slug = bin2hex(random_bytes(10));
    $fields = [
        'bride_name', 'groom_name', 'title', 'wedding_date', 'wedding_time', 'venue_name',
        'venue_address', 'google_maps_url', 'wedding_story', 'dress_code', 'contact_info',
        'theme_color', 'font_family', 'card_template'
    ];
    $data = [];
    foreach ($fields as $field) {
        $data[$field] = trim($_POST[$field] ?? '');
    }
    $data['card_template'] = resolve_invitation_template($data['card_template']);

    if ($data['bride_name'] === '' || $data['groom_name'] === '' || $data['title'] === '' || $data['wedding_date'] === '' || $data['wedding_time'] === '') {
        $_SESSION['flash_error'] = 'Bride, groom, title, date and time are required.';
        redirect('wedding');
    }

    try {
        $pdo->beginTransaction();
        $existing = $pdo->prepare('SELECT id, public_slug FROM weddings WHERE user_id = ? LIMIT 1');
        $existing->execute([$userId]);
        $row = $existing->fetch();
        $weddingId = 0;

        if ($row) {
            $update = $pdo->prepare('UPDATE weddings SET bride_name=?, groom_name=?, title=?, wedding_date=?, wedding_time=?, venue_name=?, venue_address=?, google_maps_url=?, wedding_story=?, dress_code=?, contact_info=?, theme_color=?, font_family=?, card_template=?, updated_at=NOW() WHERE user_id=?');
            $update->execute([
                $data['bride_name'], $data['groom_name'], $data['title'], $data['wedding_date'], $data['wedding_time'],
                $data['venue_name'], $data['venue_address'], $data['google_maps_url'], $data['wedding_story'],
                $data['dress_code'], $data['contact_info'], $data['theme_color'], $data['font_family'], $data['card_template'], $userId
            ]);
            $weddingId = (int) $row['id'];
        } else {
            $insert = $pdo->prepare('INSERT INTO weddings (user_id, public_slug, bride_name, groom_name, title, wedding_date, wedding_time, venue_name, venue_address, google_maps_url, wedding_story, dress_code, contact_info, theme_color, font_family, card_template, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())');
            $insert->execute([
                $userId, $slug, $data['bride_name'], $data['groom_name'], $data['title'], $data['wedding_date'],
                $data['wedding_time'], $data['venue_name'], $data['venue_address'], $data['google_maps_url'],
                $data['wedding_story'], $data['dress_code'], $data['contact_info'], $data['theme_color'], $data['font_family'], $data['card_template']
            ]);
            $weddingId = (int) $pdo->lastInsertId();
        }

        $previewGuest = $pdo->prepare('SELECT id FROM guests WHERE wedding_id = ? AND email = ? LIMIT 1');
        $previewGuest->execute([$weddingId, 'preview@local.invite']);
        $guestRow = $previewGuest->fetch();
        if ($guestRow) {
            $previewGuestId = (int) $guestRow['id'];
        } else {
            $createGuest = $pdo->prepare('INSERT INTO guests (wedding_id, full_name, phone, email, category, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
            $createGuest->execute([$weddingId, 'Invitation Preview', '', 'preview@local.invite', 'System']);
            $previewGuestId = (int) $pdo->lastInsertId();
        }

        $previewInvite = $pdo->prepare('SELECT id FROM invitations WHERE wedding_id = ? AND guest_id = ? LIMIT 1');
        $previewInvite->execute([$weddingId, $previewGuestId]);
        $inviteRow = $previewInvite->fetch();
        $previewToken = bin2hex(random_bytes(12));
        if ($inviteRow) {
            $pdo->prepare('UPDATE invitations SET token = ?, channel = "email", status = "opened", sent_at = NOW() WHERE id = ?')
                ->execute([$previewToken, (int) $inviteRow['id']]);
        } else {
            $pdo->prepare('INSERT INTO invitations (wedding_id, guest_id, token, channel, status, sent_at, created_at) VALUES (?, ?, ?, "email", "opened", NOW(), NOW())')
                ->execute([$weddingId, $previewGuestId, $previewToken]);
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash_error'] = 'Failed to save wedding details. Please try again.';
        redirect('wedding');
    }

    $_SESSION['flash_success'] = 'Wedding details saved and invitation card generated.';
    redirect('invite&t=' . urlencode($previewToken));
}

if ($route === 'guest.add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    validate_csrf();
    $userId = (int) current_user()['id'];
    $weddingStmt = $pdo->prepare('SELECT id FROM weddings WHERE user_id=? LIMIT 1');
    $weddingStmt->execute([$userId]);
    $wedding = $weddingStmt->fetch();
    if (!$wedding) {
        $_SESSION['flash_error'] = 'Please configure your wedding first.';
        redirect('wedding');
    }

    $insert = $pdo->prepare('INSERT INTO guests (wedding_id, full_name, phone, email, category, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
    $insert->execute([
        $wedding['id'],
        trim($_POST['full_name'] ?? ''),
        trim($_POST['phone'] ?? ''),
        trim($_POST['email'] ?? ''),
        trim($_POST['category'] ?? 'Friends'),
    ]);
    $_SESSION['flash_success'] = 'Guest added successfully.';
    redirect('guests');
}

if ($route === 'invite.send' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    validate_csrf();
    $guestId = (int) ($_POST['guest_id'] ?? 0);
    $weddingId = (int) ($_POST['wedding_id'] ?? 0);
    $channel = $_POST['channel'] ?? 'email';
    $recipient = trim($_POST['recipient'] ?? '');

    if (!in_array($channel, ['email', 'sms'], true)) {
        $_SESSION['flash_error'] = 'Invalid delivery channel selected.';
        redirect('invitations');
    }

    if ($channel === 'email' && !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['flash_error'] = 'Please provide a valid recipient email address.';
        redirect('invitations');
    }

    if ($channel === 'sms' && !preg_match('/^\+?[0-9]{8,15}$/', $recipient)) {
        $_SESSION['flash_error'] = 'Please provide a valid recipient phone number in international format.';
        redirect('invitations');
    }

    $guestStmt = $pdo->prepare('SELECT id, full_name FROM guests WHERE id = ? AND wedding_id = ? LIMIT 1');
    $guestStmt->execute([$guestId, $weddingId]);
    $guest = $guestStmt->fetch();
    if (!$guest) {
        $_SESSION['flash_error'] = 'Selected guest not found for this wedding.';
        redirect('invitations');
    }

    $weddingStmt = $pdo->prepare('SELECT id, title FROM weddings WHERE id = ? LIMIT 1');
    $weddingStmt->execute([$weddingId]);
    $wedding = $weddingStmt->fetch();
    if (!$wedding) {
        $_SESSION['flash_error'] = 'Wedding record not found.';
        redirect('invitations');
    }

    $token = bin2hex(random_bytes(12));
    $invitationPdfLink = app_url('?r=invite.pdf&t=' . urlencode($token));
    $invitationRsvpLink = app_url('?r=invite&t=' . urlencode($token));

    $insert = $pdo->prepare('INSERT INTO invitations (wedding_id, guest_id, token, channel, status, sent_at, created_at) VALUES (?, ?, ?, ?, "sent", NOW(), NOW())');
    $insert->execute([$weddingId, $guestId, $token, $channel]);
    $invitationId = (int) $pdo->lastInsertId();

    $sendResult = ['ok' => false, 'message' => 'Unknown delivery error.'];
    if ($channel === 'email') {
        $sendResult = send_email_invitation(
            $recipient,
            (string) $guest['full_name'],
            (string) $wedding['title'],
            $invitationPdfLink,
            $invitationRsvpLink
        );
        $pdo->prepare('INSERT INTO email_logs (invitation_id, recipient, status, provider, created_at) VALUES (?, ?, ?, "smtp", NOW())')
            ->execute([$invitationId, $recipient, $sendResult['ok'] ? 'sent' : 'failed']);
    } else {
        $sendResult = send_sms_invitation(
            $recipient,
            (string) $guest['full_name'],
            (string) $wedding['title'],
            $invitationPdfLink,
            $invitationRsvpLink
        );
        $pdo->prepare('INSERT INTO sms_logs (invitation_id, recipient, status, provider, created_at) VALUES (?, ?, ?, "twilio", NOW())')
            ->execute([$invitationId, $recipient, $sendResult['ok'] ? 'sent' : 'failed']);
    }

    if ($sendResult['ok']) {
        $_SESSION['flash_success'] = ucfirst($channel) . ' invitation sent successfully.';
    } else {
        $_SESSION['flash_error'] = ucfirst($channel) . ' delivery failed: ' . $sendResult['message'];
    }

    redirect('invitations');
}

if ($route === 'rsvp.submit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();
    $token = trim($_POST['token'] ?? '');
    $status = $_POST['status'] ?? 'pending';
    $attendees = (int) ($_POST['attendees'] ?? 1);
    $message = trim($_POST['message'] ?? '');

    $invitation = $pdo->prepare('SELECT id FROM invitations WHERE token = ? LIMIT 1');
    $invitation->execute([$token]);
    $inv = $invitation->fetch();
    if (!$inv) {
        $_SESSION['flash_error'] = 'Invalid invitation token.';
        redirect('home');
    }

    $pdo->prepare('INSERT INTO rsvps (invitation_id, status, attendees_count, message, created_at) VALUES (?, ?, ?, ?, NOW())')
        ->execute([(int) $inv['id'], $status, $attendees, $message]);
    $pdo->prepare('UPDATE invitations SET status = ? WHERE id = ?')->execute([$status, (int) $inv['id']]);
    $_SESSION['flash_success'] = 'Thank you. Your RSVP was received.';
    redirect('invite&t=' . urlencode($token));
}

$user = current_user();
$title = 'Elegant Wedding Invitations';
$view = 'home';
$data = [];

switch ($route) {
    case 'home':
        $view = 'home';
        break;
    case 'about':
        $title = 'About';
        $view = 'about';
        break;
    case 'pricing':
        $title = 'Pricing';
        $view = 'pricing';
        break;
    case 'contact':
        $title = 'Contact';
        $view = 'contact';
        break;
    case 'register':
        $title = 'Create Account';
        $view = 'register';
        break;
    case 'login':
        $title = 'Sign In';
        $view = 'login';
        break;
    case 'dashboard':
        require_login();
        $title = 'Dashboard';
        $view = 'dashboard';
        $userId = (int) $user['id'];
        $stats = [
            'guests' => 0,
            'sent' => 0,
            'accepted' => 0,
            'declined' => 0,
            'pending' => 0,
        ];
        $statsQuery = $pdo->prepare('SELECT
            (SELECT COUNT(*) FROM guests g JOIN weddings w ON g.wedding_id = w.id WHERE w.user_id = ?) AS guests,
            (SELECT COUNT(*) FROM invitations i JOIN weddings w ON i.wedding_id = w.id WHERE w.user_id = ?) AS sent,
            (SELECT COUNT(*) FROM invitations i JOIN weddings w ON i.wedding_id = w.id WHERE w.user_id = ? AND i.status = "accepted") AS accepted,
            (SELECT COUNT(*) FROM invitations i JOIN weddings w ON i.wedding_id = w.id WHERE w.user_id = ? AND i.status = "declined") AS declined,
            (SELECT COUNT(*) FROM invitations i JOIN weddings w ON i.wedding_id = w.id WHERE w.user_id = ? AND i.status = "sent") AS pending');
        $statsQuery->execute([$userId, $userId, $userId, $userId, $userId]);
        $stats = $statsQuery->fetch() ?: $stats;
        $data['stats'] = $stats;
        break;
    case 'wedding':
        require_login();
        $title = 'Wedding Setup';
        $view = 'wedding';
        $stmt = $pdo->prepare('SELECT * FROM weddings WHERE user_id = ? LIMIT 1');
        $stmt->execute([(int) $user['id']]);
        $data['wedding'] = $stmt->fetch();
        $data['templates'] = invitation_templates();
        break;
    case 'guests':
        require_login();
        $title = 'Guest List';
        $view = 'guests';
        $wedding = $pdo->prepare('SELECT id FROM weddings WHERE user_id = ? LIMIT 1');
        $wedding->execute([(int) $user['id']]);
        $w = $wedding->fetch();
        $data['wedding_id'] = $w['id'] ?? null;
        $list = [];
        if ($data['wedding_id']) {
            $q = $pdo->prepare('SELECT * FROM guests WHERE wedding_id = ? ORDER BY id DESC');
            $q->execute([(int) $data['wedding_id']]);
            $list = $q->fetchAll();
        }
        $data['guests'] = $list;
        break;
    case 'invitations':
        require_login();
        $title = 'Send Invitations';
        $view = 'invitations';
        $wedding = $pdo->prepare('SELECT id, public_slug, title FROM weddings WHERE user_id = ? LIMIT 1');
        $wedding->execute([(int) $user['id']]);
        $w = $wedding->fetch();
        $data['wedding'] = $w;
        $data['guests'] = [];
        $data['invites'] = [];
        if ($w) {
            $q = $pdo->prepare('SELECT * FROM guests WHERE wedding_id = ? ORDER BY full_name');
            $q->execute([(int) $w['id']]);
            $data['guests'] = $q->fetchAll();

            $i = $pdo->prepare('SELECT i.*, g.full_name, g.email, g.phone FROM invitations i JOIN guests g ON i.guest_id = g.id WHERE i.wedding_id = ? ORDER BY i.id DESC');
            $i->execute([(int) $w['id']]);
            $data['invites'] = $i->fetchAll();
        }
        break;
    case 'invite':
        $token = trim($_GET['t'] ?? '');
        $invite = $pdo->prepare('SELECT i.*, g.full_name, w.title, w.bride_name, w.groom_name, w.wedding_date, w.wedding_time, w.venue_name, w.venue_address, w.google_maps_url, w.wedding_story, w.theme_color, w.font_family, w.card_template
            FROM invitations i
            JOIN guests g ON i.guest_id = g.id
            JOIN weddings w ON i.wedding_id = w.id
            WHERE i.token = ?
            LIMIT 1');
        $invite->execute([$token]);
        $data['invite'] = $invite->fetch();
        if (!$data['invite']) {
            $_SESSION['flash_error'] = 'Invitation not found.';
            redirect('home');
        }
        $title = 'Wedding Invitation';
        $view = 'invite_view';
        break;
    case 'invite.pdf':
        $token = trim($_GET['t'] ?? '');
        $invite = $pdo->prepare('SELECT i.*, g.full_name, w.title, w.bride_name, w.groom_name, w.wedding_date, w.wedding_time, w.venue_name, w.venue_address, w.google_maps_url, w.wedding_story, w.theme_color, w.font_family, w.card_template
            FROM invitations i
            JOIN guests g ON i.guest_id = g.id
            JOIN weddings w ON i.wedding_id = w.id
            WHERE i.token = ?
            LIMIT 1');
        $invite->execute([$token]);
        $inviteData = $invite->fetch();
        if (!$inviteData) {
            http_response_code(404);
            echo 'Invitation not found.';
            exit;
        }

        $pdfContent = generate_invitation_pdf($inviteData);
        $filename = 'invitation-' . preg_replace('/[^a-z0-9\-]+/i', '-', strtolower((string) ($inviteData['title'] ?? 'wedding'))) . '.pdf';
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdfContent));
        echo $pdfContent;
        exit;
    case 'admin':
        require_admin();
        $title = 'Admin Panel';
        $view = 'admin';
        $data['users'] = $pdo->query('SELECT id, name, email, role, created_at FROM users ORDER BY id DESC')->fetchAll();
        break;
    default:
        http_response_code(404);
        $title = 'Not Found';
        $view = '404';
        break;
}

render($view, array_merge($data, [
    'title' => $title,
    'route' => $route,
    'csrf' => ensure_csrf(),
    'flashSuccess' => flash('flash_success'),
    'flashError' => flash('flash_error'),
]));
