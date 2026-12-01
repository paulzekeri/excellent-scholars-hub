@extends('layouts.app')

@section('title', 'User Guide & Manual')

@section('content')
@php
    $guideUser = auth()->user();

    /*
    | The guide is role-aware: each account only sees the sections for screens it
    | can actually open. The CEO shares the admin area but also owns finance.
    */
    $guideIsCeo = $guideUser->isCeo();
    $guideIsAdmin = $guideUser->isAdministrator();   // administrator or CEO
    $guideIsTutor = $guideUser->isTutor();
    $guideIsParent = $guideUser->isParent();
    $guideIsLearner = $guideUser->isLearner();

    $guideRoleLabel = $guideIsCeo
        ? 'CEO'
        : ($guideUser->isAdmin()
            ? 'Administrator'
            : ($guideIsTutor ? 'Tutor' : ($guideIsParent ? 'Parent / Guardian' : 'Learner')));

    $guideRoleIcon = $guideIsAdmin
        ? 'fa-user-shield'
        : ($guideIsTutor ? 'fa-chalkboard-teacher' : ($guideIsParent ? 'fa-users' : 'fa-user-graduate'));
@endphp
<style>
    .guide-section {
        scroll-margin-top: 100px;
    }
    .guide-toc {
        position: sticky;
        top: 100px;
    }
    .guide-card {
        transition: all 0.3s ease;
    }
    .guide-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1);
    }
    .step-number {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #4f46e5;
        color: white;
        font-weight: bold;
        font-size: 14px;
        flex-shrink: 0;
    }
    .tip-box {
        background: #ecfdf5;
        border-left: 4px solid #10b981;
        padding: 16px;
        border-radius: 8px;
        margin: 16px 0;
    }
    .warning-box {
        background: #fffbeb;
        border-left: 4px solid #f59e0b;
        padding: 16px;
        border-radius: 8px;
        margin: 16px 0;
    }
    .info-box {
        background: #eff6ff;
        border-left: 4px solid #3b82f6;
        padding: 16px;
        border-radius: 8px;
        margin: 16px 0;
    }
</style>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="text-center mb-12">
        <h1 class="text-4xl font-bold text-gray-800 mb-4">
            <i class="fas fa-book-open text-blue-600 mr-3"></i>User Guide & Manual
        </h1>
        <p class="text-lg text-gray-600 max-w-3xl mx-auto">
            Welcome to <strong>Excellent Scholars Hub (ESH)</strong> — your all-in-one Learning Management System.
            This guide walks you through the screens your role can use, from getting started to the day-to-day tasks.
        </p>
        <div class="mt-5 inline-flex flex-wrap items-center justify-center gap-2 rounded-full bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-800">
            <i class="fas {{ $guideRoleIcon }}"></i>
            <span>Showing the guide for your role: {{ $guideRoleLabel }}</span>
        </div>
        <p class="mt-2 text-xs text-gray-500">Sections for other roles are hidden — the menu only shows what your account can open.</p>
    </div>

    <div class="lg:grid lg:grid-cols-4 lg:gap-8">
        <!-- Table of Contents (Sidebar) -->
        <div class="lg:col-span-1">
            <div class="guide-toc bg-white rounded-xl shadow-md p-6 mb-8 lg:mb-0">
                <h3 class="font-bold text-gray-800 mb-4"><i class="fas fa-list mr-2 text-blue-600"></i>Quick Navigation</h3>
                <nav class="space-y-2 text-sm">
                    <a href="#getting-started" class="block text-gray-600 hover:text-blue-600 hover:bg-blue-50 px-3 py-2 rounded transition">
                        <i class="fas fa-flag mr-2"></i>Getting Started
                    </a>
                    @if($guideIsAdmin)
                    <a href="#for-admins" class="block text-gray-600 hover:text-blue-600 hover:bg-blue-50 px-3 py-2 rounded transition">
                        <i class="fas fa-user-shield mr-2"></i>For Administrators
                    </a>
                    @endif
                    @if($guideIsTutor)
                    <a href="#for-tutors" class="block text-gray-600 hover:text-blue-600 hover:bg-blue-50 px-3 py-2 rounded transition">
                        <i class="fas fa-chalkboard-teacher mr-2"></i>For Tutors
                    </a>
                    @endif
                    @if($guideIsLearner)
                    <a href="#for-learners" class="block text-gray-600 hover:text-blue-600 hover:bg-blue-50 px-3 py-2 rounded transition">
                        <i class="fas fa-user-graduate mr-2"></i>For Learners (Students)
                    </a>
                    @endif
                    @if($guideIsParent)
                    <a href="#for-parents" class="block text-gray-600 hover:text-blue-600 hover:bg-blue-50 px-3 py-2 rounded transition">
                        <i class="fas fa-users mr-2"></i>For Parents/Guardians
                    </a>
                    @endif
                    <a href="#messages" class="block text-gray-600 hover:text-blue-600 hover:bg-blue-50 px-3 py-2 rounded transition">
                        <i class="fas fa-comments mr-2"></i>Messages
                    </a>
                    <a href="#notifications" class="block text-gray-600 hover:text-blue-600 hover:bg-blue-50 px-3 py-2 rounded transition">
                        <i class="fas fa-bell mr-2"></i>Notifications
                    </a>
                    @if($guideIsParent || $guideIsCeo)
                    <a href="#payments" class="block text-gray-600 hover:text-blue-600 hover:bg-blue-50 px-3 py-2 rounded transition">
                        <i class="fas fa-file-invoice-dollar mr-2"></i>{{ $guideIsParent ? 'Fees & Payments' : 'Verifying Fees' }}
                    </a>
                    @endif
                    @if($guideIsAdmin || $guideIsTutor || $guideIsParent)
                    <a href="#learning-goals" class="block text-gray-600 hover:text-blue-600 hover:bg-blue-50 px-3 py-2 rounded transition">
                        <i class="fas fa-bullseye mr-2"></i>Learning Goals
                    </a>
                    @endif
                    @if($guideIsAdmin)
                    <a href="#broadcasts" class="block text-gray-600 hover:text-blue-600 hover:bg-blue-50 px-3 py-2 rounded transition">
                        <i class="fas fa-bullhorn mr-2"></i>Broadcasts
                    </a>
                    @endif
                    <a href="#faq" class="block text-gray-600 hover:text-blue-600 hover:bg-blue-50 px-3 py-2 rounded transition">
                        <i class="fas fa-question-circle mr-2"></i>FAQ & Troubleshooting
                    </a>
                </nav>
            </div>
        </div>

        <!-- Main Content -->
        <div class="lg:col-span-3 space-y-10">

            <!-- ========== GETTING STARTED ========== -->
            <section id="getting-started" class="guide-section bg-white rounded-xl shadow-md p-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    <i class="fas fa-flag text-blue-600 mr-2"></i>Getting Started
                </h2>

                <h3 class="text-lg font-semibold text-gray-700 mb-3">What is Excellent Scholars Hub?</h3>
                <p class="text-gray-600 mb-6">
                    Excellent Scholars Hub (ESH) is a web-based Learning Management System (LMS) designed to connect
                    <strong>Administrators</strong>, the <strong>CEO</strong>, <strong>Tutors</strong>,
                    <strong>Learners (Students)</strong>, and <strong>Parents/Guardians</strong> in one seamless platform.
                    It enables class management, assignment submissions, attendance tracking, learning material sharing,
                    payment recording (parents record, the CEO verifies), messaging, and progress monitoring.
                </p>

                <h3 class="text-lg font-semibold text-gray-700 mb-3">The public website</h3>
                <p class="text-gray-600 mb-6">
                    Visitors who are not signed in land on the school's public page: a rotating hero slider, programme
                    cards built from your active classes, how-it-works steps, testimonials, the about/contact block and a
                    <strong>Register for classes</strong> button. The <strong>Book a video-call assessment</strong> form
                    lives there too. Signed-in users go straight to their dashboard.
                </p>

                <h3 class="text-lg font-semibold text-gray-700 mb-3">How to Create an Account</h3>
                <ol class="space-y-3 mb-6">
                    <li class="flex items-start gap-3">
                        <span class="step-number mt-0.5">1</span>
                        <div>
                            <p class="font-medium text-gray-800">Go to the Registration Page</p>
                            <p class="text-sm text-gray-600">Click the <strong>"Register here"</strong> link on the login page, or navigate to <code class="bg-gray-100 px-2 py-0.5 rounded text-sm">{{ route('register') }}</code></p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="step-number mt-0.5">2</span>
                        <div>
                            <p class="font-medium text-gray-800">Learner Registration Only</p>
                            <p class="text-sm text-gray-600">The public form enrols a child, so it no longer asks who is registering — <strong>Learner</strong> is the only account it can create. Parents, tutors and staff do not register here: an administrator or the CEO creates a tutor account from <strong>Users → Add user</strong>.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="step-number mt-0.5">3</span>
                        <div>
                            <p class="font-medium text-gray-800">Fill in Your Details</p>
                            <p class="text-sm text-gray-600">The fields are labelled <strong>Learner Full Name</strong>, <strong>Learner Username</strong>, <strong>Learner Email</strong> (optional for a child with no email) and <strong>Learner Phone</strong> (optional) so they are never confused with the parent/guardian details below.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="step-number mt-0.5">4</span>
                        <div>
                            <p class="font-medium text-gray-800">Parent/Guardian Details</p>
                            <p class="text-sm text-gray-600">The parent/guardian section appears and you must provide the <strong>Parent/Guardian Full Name</strong> and <strong>Parent/Guardian Email</strong>. The guardian email is <strong>required</strong> — it is where login details and password resets go when the child has no mailbox. A parent account is created automatically when that email is new and the login details are emailed to it.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="step-number mt-0.5">5</span>
                        <div>
                            <p class="font-medium text-gray-800">Create Password & Submit</p>
                            <p class="text-sm text-gray-600">Create a password (minimum 8 characters), confirm it, and click <strong>"Create Learner Account"</strong>.</p>
                        </div>
                    </li>
                </ol>

                <div class="tip-box">
                    <p class="text-sm text-gray-700"><strong>💡 Tip:</strong> If you are an <strong>Administrator</strong>, the <strong>CEO</strong> or a <strong>Tutor</strong>, your account will be created by the school directly (tutors are added by an administrator or the CEO from <strong>Users → Add user</strong>) — you won't register via the public form.</p>
                </div>

                <h3 class="text-lg font-semibold text-gray-700 mb-3">How to Log In</h3>
                <ol class="space-y-3 mb-6">
                    <li class="flex items-start gap-3">
                        <span class="step-number mt-0.5">1</span>
                        <div>
                            <p class="font-medium text-gray-800">Go to the Login Page</p>
                            <p class="text-sm text-gray-600">Navigate to <code class="bg-gray-100 px-2 py-0.5 rounded text-sm">{{ route('login') }}</code></p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="step-number mt-0.5">2</span>
                        <div>
                            <p class="font-medium text-gray-800">Enter Credentials</p>
                            <p class="text-sm text-gray-600">Enter your <strong>Email or username</strong> and your <strong>Password</strong>.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="step-number mt-0.5">3</span>
                        <div>
                            <p class="font-medium text-gray-800">Click "Sign in"</p>
                            <p class="text-sm text-gray-600">You'll be automatically redirected to your role-specific dashboard.</p>
                        </div>
                    </li>
                </ol>

                <div class="tip-box">
                    <p class="text-sm text-gray-700"><strong>💡 Tip:</strong> Check the <strong>"Remember me"</strong> box to stay logged in on your personal device.</p>
                </div>

                <h3 class="text-lg font-semibold text-gray-700 mb-3">Navigating the Platform</h3>
                <p class="text-gray-600 mb-4">
                    After logging in, a <strong>blue navigation menu sits on the left</strong> and the top bar carries
                    your quick actions (Messages <i class="fas fa-comments"></i>, Notifications <i class="fas fa-bell"></i>,
                    Help <i class="fas fa-question-circle"></i> and <strong>Logout</strong>). The left menu is split into
                    labelled groups so it stays short and tidy as new screens are added:
                </p>
                <ul class="list-disc list-inside text-sm text-gray-600 mb-4 space-y-1">
                    <li><strong>Overview</strong> — your dashboard</li>
                    @if($guideIsAdmin)
                        <li><strong>Academics</strong> — classes, subjects, grades, schedules, attendance, assignment review, materials and the class library</li>
                    @elseif($guideIsTutor)
                        <li><strong>Teaching</strong> — your schedules, assignments, materials, class library and learning goals</li>
                    @elseif($guideIsLearner)
                        <li><strong>My Learning</strong> — your classes, assignments, materials and class library</li>
                    @endif
                    @if($guideIsAdmin)
                        <li><strong>People</strong> — user and role management (administrators only)</li>
                    @endif
                    @if($guideIsParent)
                        <li><strong>Finance</strong> — <em>Fees &amp; Payments</em>: record what you paid and track the balance</li>
                    @elseif($guideIsCeo)
                        <li><strong>Finance</strong> — <em>Payments</em> (verify what parents recorded) and <em>Bank accounts</em></li>
                    @endif
                    <li><strong>Communication</strong> — messages, notifications{{ $guideIsAdmin ? ' and broadcasts' : '' }}</li>
                    <li><strong>Support</strong> — this user guide</li>
                </ul>
                <div class="tip-box">
                    <p class="text-sm text-gray-700"><strong>💡 Tip:</strong> Click a group heading (e.g. <em>Academics</em>) to fold it away — the menu remembers
                        your choice next time. On a computer you can also tap the <i class="fas fa-bars"></i> button in the top bar to shrink the menu
                        to an icon rail and give the page more room. On a phone the menu hides behind the same <i class="fas fa-bars"></i> button and
                        slides out from the left.</p>
                </div>

                <h3 class="text-lg font-semibold text-gray-700 mb-3 mt-6">Install the app &amp; phone alerts</h3>
                <div class="guide-card bg-gray-50 rounded-lg p-6 mb-6">
                    <p class="text-gray-600 mb-2">
                        Excellent Scholars Hub can be installed on a phone or computer like any other app — an icon on the
                        home screen and no address bar — and it can ring the phone when something new arrives.
                    </p>
                    <ul class="list-disc list-inside text-sm text-gray-600 space-y-1">
                        <li><strong>Install:</strong> tap <strong>Install app</strong> in the blue top bar. Android and desktop browsers install in one tap; on iPhone/iPad the button opens the <strong>Share &rarr; Add to Home Screen</strong> steps.</li>
                        <li><strong>Phone alerts:</strong> open <strong>Notifications</strong> and press <strong>Enable phone alerts</strong>, then <em>Allow</em>. The phone now shows broadcasts, messages and other notices even when the app is closed. On iPhone, install the app first and open it from the home screen.</li>
                        <li>Each browser is its own device: turn alerts on once per phone or computer. The same card has a <strong>Turn off</strong> button.</li>
                        <li>Phone alerts arrive within about a minute; the bell inside the app updates instantly while a page is open.</li>
                    </ul>
                </div>

                <h3 class="text-lg font-semibold text-gray-700 mb-3 mt-6">My profile &amp; testimonials</h3>
                <p class="text-gray-600 mb-3">The <strong>person icon</strong> in the top bar opens <strong>My profile</strong> for every role.</p>
                <ul class="list-disc list-inside text-sm text-gray-600 space-y-1">
                    <li>Update your <strong>name</strong>, <strong>email</strong> and <strong>profile photo</strong> (JPG/PNG/WebP, up to 4 MB; replace or remove it at any time).</li>
                    <li>Your <strong>username</strong> is shown read-only — an administrator can change it.</li>
                    <li>Write a <strong>testimonial</strong> (up to 1,000 characters) and tick <em>“Publish my profile photo with this testimonial”</em> if you want your photo beside it. That needs a photo on your profile first.</li>
                    <li>The CEO reviews every testimonial. Its status (<em>Waiting</em>, <em>Approved</em>, <em>Rejected</em>) and any CEO note appear on <strong>My profile</strong>. Editing an approved testimonial sends it back for approval.</li>
                </ul>
            </section>

            <!-- ========== FOR ADMINISTRATORS ========== -->
            @if($guideIsAdmin)
            <section id="for-admins" class="guide-section bg-white rounded-xl shadow-md p-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    <i class="fas fa-user-shield text-orange-700 mr-2"></i>For Administrators{{ $guideIsCeo ? ' & CEO' : '' }}
                </h2>
                @if($guideIsCeo)
                    <p class="text-gray-600 mb-6">
                        As the <strong>CEO</strong> you have full control over the platform: you manage users, classes,
                        schedules, oversight and notifications, and you alone can verify <strong>Payments</strong> and
                        maintain the school <strong>Bank accounts</strong>. Your dashboard gives you an overview of key
                        platform statistics.
                    </p>
                @else
                    <p class="text-gray-600 mb-6">
                        As an <strong>Administrator</strong> you have full control over the platform: you manage users,
                        classes, schedules, oversight and notifications. You also keep the school's
                        <strong>Bank accounts</strong> up to date, and you review member <strong>Testimonials</strong>.
                        Verifying payments stays with the CEO, so <strong>Payments</strong> is not part of your menu.
                        Your dashboard gives you an overview of key platform statistics.
                    </p>
                @endif
                <div class="info-box mb-6">
                    <p class="text-sm"><strong><i class="fas fa-map-signs mr-1"></i> Admin Navigation Tip:</strong></p>
                    <p class="text-sm mt-1">The admin menu lives in the <strong>left sidebar</strong>, grouped by area:</p>
                    <ul class="list-disc list-inside text-sm mt-2 space-y-1">
                        <li><strong>Academics</strong> — <em>Classes</em>, <em>Subjects</em>, <em>Grades</em>, <em>Schedules</em>, <em>Attendance</em>, <em>Assignment Review</em> (including submission review &amp; grading) and <em>Materials</em></li>
                        @if($guideIsCeo)
                        <li><strong>Finance</strong> — <em>Payments</em> (verify what parents record) and <em>Bank accounts</em></li>
                        @endif
                        <li><strong>Communication</strong> — <em>Messages</em>, <em>Broadcasts</em> and <em>Notifications</em></li>
                        <li><strong>People</strong> — <em>Users &amp; Roles</em>, and <strong>Learning</strong> — <em>Learning Goals</em></li>
                    </ul>
                    <p class="text-sm mt-2">Standalone links: <strong>Dashboard</strong> and <strong>Help &amp; User Guide</strong>. The current page is highlighted in orange.</p>
                </div>

                <!-- Admin Dashboard -->
                <div class="guide-card bg-gray-50 rounded-lg p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-tachometer-alt text-blue-600 mr-2"></i>1. Admin Dashboard
                    </h3>
                    <p class="text-gray-600 mb-2">Your dashboard displays:</p>
                    <ul class="list-disc list-inside text-gray-600 space-y-1 mb-3">
                        <li>Total Users, Tutors, Learners, Classes, and Schedules</li>
                        @if($guideIsCeo)
                        <li>A <strong>Payments</strong> stat card — for what parents have paid and what is waiting</li>
                        @endif
                        <li>An <strong>Unread Messages</strong> card that links straight to your inbox</li>
                        <li>Recent Users (newest registrations)</li>
                        <li>Upcoming Classes (next scheduled sessions)</li>
                    </ul>
                    <p class="text-sm text-gray-500">Navigate to: <strong>Dashboard</strong> in the left menu</p>
                </div>

                <!-- Manage Users -->
                <div class="guide-card bg-gray-50 rounded-lg p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-users text-blue-600 mr-2"></i>2. Managing Users
                    </h3>
                    <p class="text-gray-600 mb-3">You can create, edit, and delete users on the platform.</p>
                    
                    <p class="font-medium text-gray-700 mb-2">To create a new user:</p>
                    <ol class="space-y-2 mb-3">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">Click <strong>"Users"</strong> in the navigation menu.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">Click the <strong>"New User"</strong> button.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">Fill in the user's name, a unique <strong>username</strong> (required for parents and learners — it is how they sign in), <strong>email</strong> (optional for a child with no mailbox), and a <strong>temporary password</strong>. The login details are emailed, and the owner picks their own password at first sign-in. For a <strong>Learner</strong>, a <strong>Parent / Guardian</strong> is required. To add a child to an existing family, open the parent's edit page and use the <strong>Add child</strong> form.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">4.</span>
                            <span class="text-gray-600">Click <strong>"Create User"</strong> to save.</span>
                        </li>
                    </ol>

                    <div class="tip-box">
                        <p class="text-sm text-gray-700"><strong>💡 Linking learners to parents:</strong> one parent can be linked to <strong>many learners</strong>, and each learner has one parent. Create the parent account first (role <strong>Parent</strong>), then link learners to that parent when you create or edit them. The <strong>Users</strong> list shows the linked parent next to each learner (or <em>Not linked</em>), and opening a parent's <strong>Edit</strong> page lists every learner linked to them.</p>
                    </div>

                    <p class="font-medium text-gray-700 mb-2">To edit or delete a user:</p>
                    <ul class="list-disc list-inside text-sm text-gray-600 space-y-1">
                        <li>Use the <strong>role</strong> chips (each shows how many accounts it holds), the <strong>status</strong> filter and the name / username / email search to narrow the list.</li>
                        <li>Click the <strong>Edit</strong> (pencil) icon next to a user to modify their details.</li>
                        <li>Click the <strong>Delete</strong> (trash) icon to remove a user (requires confirmation).</li>
                    </ul>
                </div>

                <!-- Admissions -->
                <div class="guide-card bg-gray-50 rounded-lg p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-user-plus text-blue-600 mr-2"></i>Enquiries &amp; admissions
                    </h3>
                    <p class="text-gray-600 mb-3">
                        A prospective learner has no account yet. Capture the WhatsApp message or call under
                        <strong>People &rarr; Admissions &rarr; Capture enquiry</strong>: the child's name, the guardian's
                        name and phone, where they came from, and any notes.
                    </p>
                    <ul class="list-disc list-inside text-sm text-gray-600 space-y-1 mb-3">
                        <li>The tabs show <strong>Open</strong>, <strong>All</strong>, <strong>New</strong>, <strong>Contacted</strong>, <strong>Declined</strong> and <strong>Archived</strong>; search by child, guardian, phone, email or reference, and filter by source.</li>
                        <li>Open an enquiry for the guardian's phone and email, a ready-to-send <strong>WhatsApp</strong> button, the status form and the <strong>timeline</strong> where every call, message and status change is logged.</li>
                        <li>Declining needs a reason; <strong>Archived</strong> is final. The assessment and enrolment steps arrive in the next release, so those moves are deliberately closed today.</li>
                        <li>Requests made through the <strong>“Book a video-call assessment”</strong> form on the public website arrive here as <strong>New</strong> (source <em>Website</em>) and every administrator/CEO is notified.</li>
                        <li>Once an enquiry is <strong>Contacted</strong>, use the <strong>Assessment calls</strong> card to book the call: pick the tutor, date/time, platform and paste the Google Meet/Zoom link. The guardian is emailed the join link (the WhatsApp button sends the same message), and you, the CEO and the tutor all join from it.</li>
                        <li>After the call, open the assessment and <strong>record the result</strong>. Completing it moves the enquiry to <strong>Assessed</strong>; choosing a recommended class moves it to <strong>Awaiting enrolment</strong>. A no-show sends it back to <strong>Contacted</strong> so you can rebook. Reports download from the same page.</li>
                        <li>When the child is <strong>Awaiting enrolment</strong>, click <strong>Convert to learner</strong>: confirm the child's username (their email is optional), the guardian's username (or reuse the existing parent matched by their email) and the class. Both accounts get temporary passwords, the child is enrolled, and the logins are emailed to the guardian — or shown to you when mail is not configured.</li>
                    </ul>
                    <p class="text-sm text-gray-600">The dashboard shows <strong>New Enquiries</strong> and <strong>Enquiries In Progress</strong> so nothing gets forgotten.</p>
                </div>

                <!-- Manage Classes -->
                <div class="guide-card bg-gray-50 rounded-lg p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-chalkboard text-sun-ink mr-2"></i>3. Managing Classes
                    </h3>
                    <p class="text-gray-600 mb-3">Create and manage the classes (subjects/courses) on the platform.</p>

                    <p class="font-medium text-gray-700 mb-2">To create a class:</p>
                    <ol class="space-y-2 mb-3">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">Go to <strong>"Classes"</strong> in the navigation menu.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">Click <strong>"New Class"</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">Fill in: <strong>Name</strong>, <strong>Class Code</strong> (optional), the <strong>Lead Tutor</strong> (class coordinator), set <strong>Max Students</strong> (optional — leave blank for no limit), and add a <strong>Description</strong> (optional). Under <strong>Subjects &amp; Teachers</strong>, add every subject the class teaches and choose the teacher for each one — the same teacher can take more than one subject, and a subject can be left unassigned for now.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">4.</span>
                            <span class="text-gray-600">Click <strong>"Create Class"</strong>.</span>
                        </li>
                    </ol>

                    <div class="tip-box">
                        <p class="text-sm text-gray-700"><strong>💡 Tip:</strong> <strong>Class Code is optional.</strong> Leave it blank and the school generates a short, unique code from the class name (for example <em>MATHS-7K2QP</em>) that learners can use for enrollment.</p>
                        <p class="text-sm text-gray-700 mt-2"><strong>💡 Tip:</strong> <strong>Max Students is optional too.</strong> Leave it blank for a class with no cap — the list and detail pages show <strong>No limit</strong>, and enrolment is never blocked by capacity.</p>
                        <p class="text-sm text-gray-700 mt-2"><strong>💡 Tip:</strong> <strong>Subjects are managed separately.</strong> Add Biology, Physics, Chemistry and the rest once under <strong>Academics → Subjects</strong>, and they appear in every class form. You can also pick <em>+ Add a new subject…</em> directly on a class form and it is saved to that list automatically.</p>
                        <p class="text-sm text-gray-700 mt-2"><strong>💡 Tip:</strong> <strong>Grades are managed separately too.</strong> Add or rename grades such as <em>KG1 - Pre Primary</em> under <strong>Academics → Grades</strong>; the same list fills the grade dropdown on learner registration, admin user creation, assessment booking, enquiries and the class form.</p>
                        <p class="text-sm text-gray-700 mt-2"><strong>💡 Tip:</strong> <strong>Filter the classes list</strong> by <strong>Class name</strong>, <strong>Subject</strong> or <strong>Tutor</strong> with the filters above the table. The tutor filter also finds classes where that tutor only takes one subject, and the filters combine.</p>
                        <p class="text-sm text-gray-700 mt-2"><strong>💡 Tip:</strong> <strong>Choose what the website advertises.</strong> Classes are <strong>off by default</strong> — nothing appears on the website until you switch a class on. Use the switch in the <strong>Landing Page</strong> column of the Classes list (also on the class page and in the class form) to show or hide a class under <em>“Some of our classes”</em>. Switching it off does not close the class — learners and tutors keep working normally.</p>
                    </div>

                    <p class="font-medium text-gray-700 mb-2">Enrolling Learners in a Class:</p>
                    <ol class="space-y-2 mb-3">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">Click the <strong>Users icon</strong> (👥) next to the class on the Classes list.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">On the class detail page, select a <strong>Learner</strong> from the dropdown and click <strong>"Enroll"</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">To remove a learner, click <strong>"Unenroll"</strong> next to their name.</span>
                        </li>
                    </ol>
                </div>

                <!-- Manage Schedules -->
                <div class="guide-card bg-gray-50 rounded-lg p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-calendar text-orange-700 mr-2"></i>4. Managing Schedules
                    </h3>
                    <p class="text-gray-600 mb-3">Schedule class sessions with dates, times, and optional meeting links.</p>
                    <ol class="space-y-2">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">Go to <strong>"Schedules"</strong> in the navigation menu.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">Click <strong>"New Schedule"</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">Fill in: <strong>Title</strong>, select the <strong>Class &amp; Subject</strong> for this lesson, then paste the <strong>Meeting Link</strong> the school created for that class (Zoom/Google Meet) &mdash; it is <strong>required</strong> and learners join with it. There is no platform to choose. The subject's teacher is attached automatically. For a single lesson set the <strong>Start/End Time</strong>; for a repeating class use the weekly builder described below.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">4.</span>
                            <span class="text-gray-600">Click <strong>"Create Schedule"</strong>.</span>
                        </li>
                    </ol>

                    <div class="tip-box">
                        <p class="text-sm text-gray-700 mb-2"><strong>One schedule per subject:</strong> a class can teach several subjects (say Mathematics, Physics and English). Each lesson belongs to <strong>one subject</strong>, so create one schedule per subject &mdash; for example Mathematics on Monday 9:00 am, Physics on Monday 11:00 am and English on Wednesday 4:00 pm. Only the teacher assigned to that subject is linked to the session, and the subject is shown on every schedule list and on the learner and tutor dashboards. A subject with no teacher cannot be scheduled until a teacher is assigned on the class page.</p>
                        <p class="text-sm text-gray-700 mb-2"><strong>Repeat a weekly lesson:</strong> set <strong>Repeat</strong> to <em>Every week on the days &amp; times I choose</em>, then add one row per day &mdash; for example <strong>10:00 am Monday</strong>, <strong>2:00 pm Wednesday</strong> and <strong>6:00 pm Friday</strong>. Choose a <strong>Repeats from</strong> date and a <strong>Repeat until</strong> date: each row is created every week on its own day and time, so one form builds the whole timetable. Enrolled learners and the tutor see every session on their dashboards automatically.</p>
                        <p class="text-sm text-gray-700"><strong>Meeting link:</strong> the school creates the video room for each class and sends the link out; paste it under <strong>Meeting Link</strong> when scheduling &mdash; it is <strong>required</strong> and there is no platform choice. Sessions created before this rule have no link, so they show no <strong>Join</strong> button for learners and are listed under <strong>Schedules → Sessions without a link</strong> for cleanup.</p>
                        <p class="text-sm text-gray-700"><strong>One week at a time:</strong> the Schedules page opens on the <strong>current week</strong>, grouped by day, so a class that repeats for years never turns into pages of rows. Use <strong>Previous week</strong> / <strong>Next week</strong> to move around and <strong>This week</strong> to jump back; sessions scheduled for today are highlighted in yellow, and each day heading shows how many sessions it holds. <strong>All schedules</strong> shows the full history, 25 sessions per page, when you need to look something up.</p>
                        <p class="text-sm text-gray-700"><strong>Find a certain day:</strong> the Schedules page has a filter bar &mdash; pick a <strong>Class</strong>, a <strong>Subject</strong>, a <strong>Tutor</strong>, a <strong>Start Time (day)</strong> date and/or a <strong>Status</strong>, then click <strong>Filter</strong>. The <strong>Today</strong> link jumps straight to today's sessions, <strong>This week</strong> clears only the date, and <strong>Reset</strong> clears everything. The count under the filter bar tells you how many sessions matched.</p>
                        <p class="text-sm text-gray-700"><strong>Tutors fix their own lessons:</strong> a tutor can change the <strong>time</strong> and the <strong>meeting link</strong> of their own sessions from <strong>Schedules → Edit</strong> (the pencil), and nothing else on the row. A session already marked <strong>Completed</strong> is locked for them — reopen it or edit it here as the school.</p>
                        <p class="text-sm text-gray-700"><strong>Sessions without a link:</strong> classes created before the meeting link became compulsory cannot be joined (no <strong>Join</strong> button appears for learners). Open <strong>Schedules → Sessions without a link</strong>, pick a <strong>Class</strong> and a <strong>date range</strong>, check the list, tick the box and delete the whole set in one step. The screen only ever lists sessions with <strong>no link</strong>, <strong>skips completed sessions</strong> (they already count on the tutor report), and removes their attendance records with them.</p>
                    </div>

                    <p class="font-medium text-gray-700 mt-4 mb-2">To tick a class as completed:</p>
                    <ul class="list-disc list-inside text-sm text-gray-600 space-y-1">
                        <li>After the scheduled end time, use the green <strong>tick</strong> on the Schedules list (or <strong>Mark completed</strong> on the session page). If the class was in an earlier week, step back with <strong>Previous week</strong> &mdash; or open <strong>All schedules</strong> and filter by class or tutor.</li>
                        <li>The tick records who confirmed it and when, and the class starts counting on the monthly tutor report.</li>
                        <li>If it was ticked by mistake, use the yellow <strong>undo</strong> button (or <strong>Reopen</strong>) — it stops counting.</li>
                    </ul>
                </div>

                <!-- Verify Payments -->
                @if($guideIsCeo)
                <div class="guide-card bg-gray-50 rounded-lg p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-money-bill text-orange-700 mr-2"></i>5. Verifying Fees <span class="text-xs font-bold text-orange-700 align-middle">(CEO ONLY)</span>
                    </h3>
                    <div class="info-box mb-3">
                        <p class="text-sm text-gray-700">
                            <strong>🔒 Access:</strong> the school-side payment screens are restricted to the <strong>CEO</strong> account.
                            Regular administrators do not see the Payments link at all, and any attempt to open the payment pages
                            directly is refused with a <strong>"403 Forbidden"</strong> error. Parents do not record here — they use
                            their own <strong>Fees &amp; Payments</strong> screen.
                        </p>
                    </div>
                    <p class="text-gray-600 mb-3">
                        Parents record every payment (one parent paying for two or three children is quicker than the CEO entering
                        a hundred). Your job is to check the money reached the bank or the cash book.
                    </p>

                    <div class="bg-white border border-blue-200 rounded-lg p-4 mb-4">
                        <p class="text-sm font-semibold text-gray-800"><i class="fas fa-building-columns text-blue-600 mr-1"></i> School bank accounts — add, switch off, delete</p>
                        <p class="text-sm text-gray-600 mt-1">Parents see these accounts on their payment form, so keep them exactly as the bank has them.</p>
                        <ol class="mt-2 space-y-1 text-sm text-gray-600 list-decimal list-inside">
                            <li>Open <strong>Finance → Bank accounts</strong>.</li>
                            <li>Use <strong>Add an account</strong> for the bank name, account name and number, plus a note for parents (for example <em>"use your child's full name as narration"</em>). Spaces and dashes in the number are removed for you.</li>
                            <li><strong>Switch off</strong> an account to hide it from parents without losing its history; switch it back on whenever you need it.</li>
                            <li><strong>Delete</strong> removes an account completely. Payments already recorded keep the account name and number they were saved with.</li>
                            <li>The same page shows whether <strong>card payments (Paystack)</strong> are connected; until the keys are added, parents see card as <em>coming soon</em>.</li>
                        </ol>
                    </div>

                    <p class="text-sm text-gray-600 mb-2"><strong>How the three methods are confirmed</strong></p>
                    <ul class="list-disc list-inside text-sm text-gray-600 mb-4 space-y-1">
                        <li><strong>Bank transfer</strong> — the parent picks the school account the money went into; check the statement for that account and reference.</li>
                        <li><strong>Cash</strong> — check the cash book and the bursar's receipt before verifying.</li>
                        <li><strong>Card (future)</strong> — Paystack confirms the money itself, so those records arrive already verified.</li>
                    </ul>

                    <ol class="space-y-2">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">Log in as the <strong>CEO</strong>, then go to <strong>Finance → Payments</strong>. The orange <strong>Awaiting verification</strong> button filters the queue; the <strong>Method</strong> filter narrows it to transfers or cash.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">Compare the amount, date and reference with the bank statement for a transfer — or with the cash book for cash. Open a record to see where the money was paid and the uploaded receipt.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">Money is there → click <strong>"Payment received"</strong>. The installment becomes <strong>Verified</strong> and the learner's fee is marked complete once the balance reaches zero.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">4.</span>
                            <span class="text-gray-600">Money is not there → open the record, choose <strong>"Cannot match it in the bank?"</strong>, type the reason and click <strong>"Reject payment"</strong>. The parent is notified and the balance is untouched.</span>
                        </li>
                    </ol>
                </div>
                @endif

                <!-- Send Notifications -->
                <div class="guide-card bg-gray-50 rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-bell text-green-600 mr-2"></i>6. Sending Notifications
                    </h3>
                    <p class="text-gray-600 mb-3">Send notifications to specific users or broadcast to everyone.</p>
                    <ol class="space-y-2">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">Go to the <strong>Notifications</strong> section (Admin menu).</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">Click <strong>"Send Notification"</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">Enter a <strong>Title</strong>, <strong>Message</strong>, select the <strong>Type</strong> (<strong>Information</strong> for general news, <strong>Reminder</strong> for something still to be done, <strong>Alert</strong> for urgent news), and optionally choose a specific <strong>Recipient</strong> (leave blank to send to all users).</span>
                        </li>
                    </ol>
                </div>

                <!-- Admin Oversight -->
                <div class="guide-card bg-gray-50 rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-eye text-blue-600 mr-2"></i>7. Admin Oversight — Monitoring Activities
                    </h3>
                    <p class="text-gray-600 mb-3">
                        As an Administrator (and as the CEO), you have full visibility into what's happening across all
                        classes. You can review <strong>Attendance</strong>, <strong>Assignments & Submissions</strong>
                        (including grading learner work), and <strong>Learning Materials</strong> for every class —
                        giving you complete oversight over tutors and learners.
                    </p>

                    <h4 class="font-medium text-gray-700 mb-2">
                        <i class="fas fa-clipboard-check text-blue-500 mr-1"></i> Viewing Attendance Records
                    </h4>
                    <ol class="space-y-2 mb-4">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">Click <strong>"Attendance"</strong> in the admin navigation menu.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">See a complete table of attendance records — <strong>Learner name</strong>, <strong>Class</strong>, <strong>Date/Time</strong>, <strong>Status</strong> (Present, Absent, Late, Excused), and <strong>Notes</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">Use the <strong>"Filter by Class"</strong> dropdown to view attendance for a specific class, and the <strong>"Filter by Tutor"</strong> dropdown beside it to see only the sessions a particular tutor recorded &mdash; the two work together, and choosing a class narrows the tutor list to the people who actually teach it. The table also shows who taught each session, and <strong>Clear filters</strong> resets both.</span>
                        </li>
                    </ol>

                    <h4 class="font-medium text-gray-700 mb-2">
                        <i class="fas fa-tasks text-orange-700 mr-1"></i> Viewing Assignments & Submissions
                    </h4>
                    <ol class="space-y-2 mb-4">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">Click <strong>"Assignments"</strong> in the admin navigation menu.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">View a list of all assignments with their <strong>Title</strong>, <strong>Class</strong>, <strong>Tutor</strong>, <strong>Due Date</strong>, and <strong>Status</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">Each assignment card expands to show all <strong>learner submissions</strong> — who submitted, when, their <strong>Score</strong>, and whether it's been <strong>Graded</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">4.</span>
                            <span class="text-gray-600">Use the <strong>"Filter by Class"</strong> dropdown to focus on a particular class.</span>
                        </li>
                    </ol>

                    <div class="info-box mb-4">
                        <p class="text-sm text-gray-700">
                            <strong>✅ New:</strong> Administrators and the CEO are no longer limited to viewing submissions —
                            they can open a learner's file, give it a <strong>score</strong>, add <strong>feedback</strong>,
                            and mark it as <strong>graded</strong>, exactly as the class tutor would.
                        </p>
                    </div>

                    <p class="font-medium text-gray-700 mb-2">Reviewing &amp; Grading a Submission:</p>
                    <ol class="space-y-2 mb-4">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">Click <strong>"Review &amp; Grade Submissions (n)"</strong> on an assignment card.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">Click <strong>"Download"</strong> next to a learner to open their submitted file.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">Enter the <strong>Score</strong> (out of the assignment's total points) and optional <strong>Feedback</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">4.</span>
                            <span class="text-gray-600">Click <strong>"Save Grade"</strong> — the submission status changes to <span class="text-green-600 font-medium">Graded</span> and the learner (and their parent) sees the score immediately.</span>
                        </li>
                    </ol>

                    <h4 class="font-medium text-gray-700 mb-2">
                        <i class="fas fa-folder text-orange-700 mr-1"></i> Viewing Learning Materials
                    </h4>
                    <ol class="space-y-2 mb-3">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">Click <strong>"Materials"</strong> in the admin navigation menu.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">Browse all uploaded materials across classes — <strong>Title</strong>, <strong>Class</strong>, <strong>Uploaded By</strong> (tutor name), <strong>File Type</strong>, and <strong>Date</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">Click <strong>"Download"</strong> to view any file directly.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">4.</span>
                            <span class="text-gray-600">Use the <strong>"Filter by Class"</strong> dropdown to see materials for a specific class.</span>
                        </li>
                    </ol>

                    <div class="info-box">
                        <p class="text-sm text-gray-700"><strong>📌 Note:</strong> <strong>Attendance</strong> and <strong>Learning Materials</strong> oversight pages are <strong>read-only</strong> — they let you monitor activity without interfering with tutors' work. <strong>Assignment submissions</strong> are the exception: admins and the CEO can grade them. Tutors, in turn, can only open and grade assignments that belong to them, so a tutor can never edit another tutor's grades.</p>
                    </div>
                </div>

                <!-- Class Library -->
                <div class="guide-card bg-gray-50 rounded-lg p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-book text-blue-600 mr-2"></i>8. Class Library — external links
                    </h3>
                    <p class="text-gray-600 mb-2">
                        The school's videos, PDFs and documents stay in Google Drive; this screen puts the links where
                        the class can find them, instead of losing them in the class WhatsApp group.
                    </p>
                    <ol class="space-y-2 mb-3">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">Open <strong>Academics &rarr; Class Library</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">Choose the <strong>Class</strong>, type the <strong>Title</strong> learners will click, paste the <strong>Google Drive link</strong> and pick the <strong>Type</strong> (video, PDF, document or web link). The optional description explains what is inside.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">Click <strong>Add to class library</strong>. Learners in that class see it immediately under <strong>My Learning &rarr; Class Library</strong>.</span>
                        </li>
                    </ol>
                    <div class="info-box">
                        <p class="text-sm text-gray-700"><strong>📌 Note:</strong> only the title and description are visible — the address stays in the background and opens in a new tab. A link must start with <strong>http://</strong> or <strong>https://</strong>. Use the class filter to review one class, and <strong>Remove</strong> to take a broken link down.</p>
                    </div>
                </div>

                <div class="guide-card bg-gray-50 rounded-lg p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-sun text-orange-700 mr-2"></i>Affirmations
                    </h3>
                    <p class="text-gray-600 mb-2">
                        Open <strong>Communication &rarr; Affirmations</strong> to publish the weekly motivation (up to 500 characters).
                        The newest active post replaces the card on every dashboard immediately.
                    </p>
                    <ul class="list-disc list-inside text-sm text-gray-600 space-y-1">
                        <li>Older posts stay in the history with their author and date.</li>
                        <li><strong>Switch off</strong> a post to fall back to the previous active one (or the built-in daily rotation); <strong>Switch on</strong> restores it.</li>
                        <li><strong>Delete</strong> removes it from the history.</li>
                    </ul>
                </div>

                @if($guideIsCeo)
                <div class="guide-card bg-gray-50 rounded-lg p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-star text-orange-700 mr-2"></i>Testimonials <span class="text-xs font-bold text-orange-700 align-middle">(ADMIN &amp; CEO)</span>
                    </h3>
                    <p class="text-gray-600 mb-2">
                        Members send testimonials either from <strong>Messages</strong> (choose the <em>Testimonial</em> message type)
                        or from <strong>My profile</strong>. Review them in <strong>Communication &rarr; Testimonials</strong>
                        (tabs: Waiting / Approved / Rejected / All).
                    </p>
                    <ul class="list-disc list-inside text-sm text-gray-600 space-y-1">
                        <li><strong>Edit the wording</strong> — open the quote in the review card and save a tidier version; an approved quote stays approved.</li>
                        <li><strong>Approve for the website</strong> — the testimonial appears on the public landing page three at a time in a slider, with the member's photo only if they allowed it.</li>
                        <li><strong>Reject</strong> — add a reason; the member sees it on their profile.</li>
                        <li>Only approved testimonials are public. Typical testimonials are written by parents, tutors and learners.</li>
                    </ul>
                </div>
                @endif
            </section>
            @endif

            <!-- ========== FOR TUTORS ========== -->
            @if($guideIsTutor)
            <section id="for-tutors" class="guide-section bg-white rounded-xl shadow-md p-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    <i class="fas fa-chalkboard-teacher text-green-600 mr-2"></i>For Tutors
                </h2>
                <p class="text-gray-600 mb-6">
                    As a <strong>Tutor</strong>, you can manage your class schedules, take attendance, create assignments, 
                    grade submissions, and share learning materials with your students.
                </p>

                <!-- Tutor Dashboard -->
                <div class="guide-card bg-gray-50 rounded-lg p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-tachometer-alt text-blue-600 mr-2"></i>1. Tutor Dashboard
                    </h3>
                    <p class="text-gray-600 mb-2">Your dashboard shows:</p>
                    <ul class="list-disc list-inside text-gray-600 space-y-1 mb-3">
                        <li><strong>My Classes</strong> — number of classes assigned to you</li>
                        <li><strong>Assignments</strong> — total assignments you've created</li>
                        <li><strong>Materials</strong> — total learning materials uploaded</li>
                        <li><strong>Quick Actions</strong> — buttons to quickly create schedules, assignments, or upload materials</li>
                        <li><strong>Upcoming Classes</strong> — your upcoming scheduled sessions with attendance and join buttons</li>
                    </ul>
                </div>

                <!-- Assessment calls -->
                <div class="guide-card bg-gray-50 rounded-lg p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-video text-blue-600 mr-2"></i>Assessment calls
                    </h3>
                    <p class="text-gray-600 mb-2">
                        The school books a short video call with a prospective learner and assigns it to you. The child
                        may not have an account yet — that is normal for an assessment.
                    </p>
                    <ul class="list-disc list-inside text-sm text-gray-600 space-y-1">
                        <li><strong>Today's assessment calls</strong> on your dashboard show the time, child and guardian, with a <strong>Join call</strong> button.</li>
                        <li><strong>Teaching &rarr; Assessments</strong> lists today, upcoming and past calls (yours only) with the same link, the guardian's phone number and the enquiry reference.</li>
                        <li>Everyone joins from the same Meet/Zoom link: the parent receives it by email/WhatsApp and the school sees it too.</li>
                        <li>If a parent cannot join, call the guardian's number on the card.</li>
                        <li>After the call, open it and <strong>record the result</strong>: Completed or No show, the outcome (ready / needs support / not ready), strengths, focus areas, a recommended class and level, notes, and an optional PDF/image report. Saving moves the enquiry to <strong>Assessed</strong> or <strong>Awaiting enrolment</strong> for the school.</li>
                    </ul>
                </div>

                <!-- Schedules -->
                <div class="guide-card bg-gray-50 rounded-lg p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-calendar text-orange-700 mr-2"></i>2. Managing Schedules
                    </h3>
                    <p class="text-gray-600 mb-3">Create and manage your class sessions.</p>
                    <ol class="space-y-2 mb-3">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">Go to <strong>"Schedules"</strong> in the navigation menu.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">Click <strong>"New Schedule"</strong> to create a new class session.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">Choose the <strong>Class &amp; Subject</strong> you teach (only your own subjects are listed), set the <strong>Title</strong>, then paste the <strong>Meeting Link</strong> the school sent you &mdash; it is <strong>required</strong> and there is no platform to choose. Set <strong>Repeat</strong> to <em>Every week on the days &amp; times I choose</em> and add a row per day (for example Monday 10:00 am, Wednesday 2:00 pm, Friday 6:00 pm), then choose <strong>Repeats from</strong> and <strong>Repeat until</strong> &mdash; each day repeats weekly at its own time.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">4.</span>
                            <span class="text-gray-600">After a session is done, click <strong>"Mark as Completed"</strong> to update its status.</span>
                        </li>
                    </ol>
                    <div class="tip-box">
                        <p class="text-sm text-gray-700"><strong>💡 Tip:</strong> A <strong>meeting link is required</strong> on every schedule &mdash; paste the Google Meet, Zoom (or your own meet.jit.si) link your learners will use. The same link is used for every session in the weekly series.</p>
                        <p class="text-sm text-gray-700 mt-2"><strong>💡 Tip:</strong> If a lesson moves or the video room changes, open <strong>Schedules</strong>, find the session and click the pencil (<strong>Edit</strong>). You can change <strong>only the time and the meeting link</strong> &mdash; the class, subject, title and status stay as the school set them. A session already marked <strong>Completed</strong> is locked; ask the school office to correct it.</p>
                        <p class="text-sm text-gray-700 mt-2"><strong>One week at a time:</strong> the Schedules page opens on the current week, grouped by day. Use <strong>Previous week</strong> / <strong>Next week</strong> to move around, or <strong>All schedules</strong> for the full history. If the session you need to tick (or take attendance for) was in an earlier week, step back with the arrows.</p>
                    </div>
                </div>

                <!-- Attendance -->
                <div class="guide-card bg-gray-50 rounded-lg p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-clipboard-check text-blue-600 mr-2"></i>3. Taking Attendance
                    </h3>
                    <p class="text-gray-600 mb-3">Record student attendance for your class sessions.</p>
                    <ol class="space-y-2">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">On your dashboard or schedules page, click the <strong>"Attendance"</strong> button next to a scheduled session.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">For each enrolled learner, select their attendance status:</span>
                        </li>
                    </ol>
                    <ul class="list-disc list-inside text-sm text-gray-600 space-y-1 mb-3 ml-4">
                        <li><span class="text-green-600 font-medium">Present</span> — Learner attended the session</li>
                        <li><span class="text-orange-700 font-medium">Absent</span> — Learner was absent</li>
                        <li><span class="text-sun-ink font-medium">Late</span> — Learner arrived late</li>
                        <li><span class="text-blue-600 font-medium">Excused</span> — Absence was pre-approved/excused</li>
                    </ul>
                    <ol class="space-y-2" start="3">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">Optionally add <strong>Notes</strong> for each learner.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">4.</span>
                            <span class="text-gray-600">Click <strong>"Save Attendance"</strong> to submit.</span>
                        </li>
                    </ol>
                </div>

                <!-- Assignments -->
                <div class="guide-card bg-gray-50 rounded-lg p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-tasks text-orange-700 mr-2"></i>4. Creating & Grading Assignments
                    </h3>

                    <p class="font-medium text-gray-700 mb-2">To create an assignment:</p>
                    <ol class="space-y-2 mb-4">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">Go to <strong>"Assignments"</strong> in the navigation menu.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">Click <strong>"New Assignment"</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">Fill in: <strong>Title</strong>, <strong>Description</strong>, select the <strong>Class</strong>, set <strong>Due Date</strong>, and <strong>Total Points</strong>. Under <strong>Attachments</strong> you can add up to <strong>six files</strong> &mdash; JPG, PNG or WebP pictures, or a <strong>PDF</strong> worksheet (10 MB each).</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">4.</span>
                            <span class="text-gray-600">Click <strong>"Create Assignment"</strong>.</span>
                        </li>
                    </ol>

                    <div class="info-box mb-4">
                        <p class="text-sm text-gray-700"><strong>📎 Attachments:</strong> pictures appear as thumbnails and a PDF appears as a PDF badge, on the learners' assignment cards, in your assignment list and in administrator oversight.</p>
                    </div>

                    <p class="font-medium text-gray-700 mb-2">To grade submissions:</p>
                    <ol class="space-y-2">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">On the Assignments list, click <strong>"View (number)"</strong> under Submissions to see all submitted work.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">The submissions table now includes:</span>
                        </li>
                    </ol>
                    <ul class="list-disc list-inside text-sm text-gray-600 space-y-1 mb-3 ml-4">
                        <li><strong>Submitted File</strong> — Click <strong>"Download"</strong> to view/open the learner's uploaded file</li>
                        <li><strong>Notes</strong> — Any additional notes/comments the learner provided with their submission</li>
                        <li>Also visible: <strong>Student name</strong>, <strong>Submitted At</strong> date, <strong>Score</strong>, and <strong>Status</strong></li>
                    </ul>
                    <ol class="space-y-2" start="3">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">Review the learner's uploaded file and notes, then enter a <strong>Score</strong> (out of total points) and optionally provide <strong>Feedback</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">4.</span>
                            <span class="text-gray-600">Click <strong>"Grade"</strong> to save the grade. The status will update from "submitted" to "graded".</span>
                        </li>
                    </ol>
                    <div class="info-box mt-3">
                        <p class="text-sm text-gray-700"><strong>📌 Note:</strong> After grading, the student's score and feedback are visible to both the learner and their parent/guardian on their respective dashboards.</p>
                    </div>
                    <div class="warning-box mt-3">
                        <p class="text-sm text-gray-700"><strong>⚠️ Own assignments only:</strong> You can only open and grade assignments that are assigned to <strong>you</strong>. If you try to open another tutor's assignment or submissions, the system refuses access and returns a <strong>"403 Forbidden"</strong> page. If a class needs to be reassigned, ask an administrator to update the class tutor.</p>
                    </div>
                </div>

                <!-- Materials -->
                <div class="guide-card bg-gray-50 rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-folder-open text-blue-600 mr-2"></i>5. Uploading Learning Materials
                    </h3>
                    <p class="text-gray-600 mb-3">Share documents, presentations, and other resources with your learners.</p>
                    <ol class="space-y-2">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">Go to <strong>"Materials"</strong> in the navigation menu.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">Click <strong>"Upload Material"</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">Select the <strong>Class</strong>, enter a <strong>Title</strong> and optional <strong>Description</strong>, then upload the <strong>File</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">4.</span>
                            <span class="text-gray-600">Click <strong>"Upload"</strong> to make it available to learners.</span>
                        </li>
                    </ol>
                    <div class="warning-box mt-4">
                        <p class="text-sm text-gray-700"><strong>⚠️ Note:</strong> Once uploaded, learners in the selected class can instantly view and download the material. You can also delete materials if needed.</p>
                    </div>
                </div>

                <!-- Class Library -->
                <div class="guide-card bg-gray-50 rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-book text-blue-600 mr-2"></i>6. Class Library — external links
                    </h3>
                    <p class="text-gray-600 mb-2">
                        When a resource already lives in Google Drive (a video, a PDF, a folder of worksheets), add the
                        link instead of uploading the file again.
                    </p>
                    <ol class="space-y-2 mb-3">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">Open <strong>Teaching &rarr; Class Library</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">Choose one of <strong>your classes</strong>, type the <strong>Title</strong> learners will click, paste the <strong>Google Drive link</strong>, pick the <strong>Type</strong> and add a short description.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">Click <strong>Add to class library</strong>. Learners open it from <strong>My Learning &rarr; Class Library</strong>.</span>
                        </li>
                    </ol>
                    <div class="info-box">
                        <p class="text-sm text-gray-700"><strong>📌 Note:</strong> you can add links to your own classes only, and remove the links of those classes. Learners see the title and description — the address stays in the background and opens in a new tab.</p>
                    </div>
                </div>
            </section>
            @endif

            <!-- ========== FOR LEARNERS ========== -->
            @if($guideIsLearner)
            <section id="for-learners" class="guide-section bg-white rounded-xl shadow-md p-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    <i class="fas fa-user-graduate text-blue-600 mr-2"></i>For Learners (Students)
                </h2>
                <p class="text-gray-600 mb-6">
                    As a <strong>Learner</strong>, you can view your enrolled classes, attend online sessions, submit 
                    assignments, access learning materials, and track your academic progress.
                </p>

                <!-- Learner Dashboard -->
                <div class="guide-card bg-gray-50 rounded-lg p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-tachometer-alt text-blue-600 mr-2"></i>1. Learner Dashboard
                    </h3>
                    <p class="text-gray-600 mb-2">Your dashboard shows an overview of:</p>
                    <ul class="list-disc list-inside text-gray-600 space-y-1 mb-3">
                        <li><strong>My Classes</strong> — number of classes you're enrolled in</li>
                        <li><strong>Pending Assignments</strong> — assignments not yet submitted</li>
                        <li><strong>Materials</strong> — available learning resources</li>
                        <li><strong>This Week's Sessions</strong> — your classes for the current week only; use <strong>View All</strong> for the full session history</li>
                    </ul>
                    <p class="text-gray-600 mb-2">It also lists:</p>
                    <ul class="list-disc list-inside text-gray-600 space-y-1">
                        <li>Your enrolled classes with tutor names</li>
                        <li>This week's class sessions with subject, date, time, and a <strong>"Join"</strong> button for virtual classes (past sessions show <strong>Ended</strong>)</li>
                    </ul>
                </div>

                <!-- My Classes -->
                <div class="guide-card bg-gray-50 rounded-lg p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-chalkboard text-sun-ink mr-2"></i>2. My Classes
                    </h3>
                    <p class="text-gray-600 mb-3">View your enrolled classes and their schedules. The page opens on <strong>this week</strong>; use <strong>Previous week</strong> / <strong>Next week</strong> to move around, or <strong>All sessions</strong> for the full history.</p>
                    <ol class="space-y-2">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">Go to <strong>"My Classes"</strong> in the navigation menu.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">You'll see each class with its subject, grade level, and description.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">Under each class, view <strong>This Week's Sessions</strong> with subject, dates, times, and a <strong>"Join Class"</strong> button if the session has a meeting link. Use <strong>All sessions</strong> at the top of the page to see every session, or the week arrows to browse another week.</span>
                        </li>
                    </ol>
                </div>

                <!-- Assignments -->
                <div class="guide-card bg-gray-50 rounded-lg p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-tasks text-green-600 mr-2"></i>3. Submitting Assignments
                    </h3>
                    <p class="text-gray-600 mb-3">View, submit, and track your assignment grades.</p>

                    <p class="font-medium text-gray-700 mb-2">To submit an assignment:</p>
                    <ol class="space-y-2 mb-4">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">Go to <strong>"Assignments"</strong> in the navigation menu.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">You'll see a list of assignments. Each card shows the <strong>Title</strong>, <strong>Class</strong>, <strong>Due Date</strong>, and <strong>Points</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">For unsubmitted assignments, click <strong>"Submit Assignment"</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">4.</span>
                            <span class="text-gray-600">Upload your <strong>file</strong> and optionally add <strong>Notes</strong>. A <strong>PDF</strong> is fine &mdash; as are Word, PowerPoint, Excel, text files, a photo of your page or a ZIP &mdash; up to 100 MB.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">5.</span>
                            <span class="text-gray-600">Click <strong>"Submit"</strong> to send your work to the tutor.</span>
                        </li>
                    </ol>

                    <p class="font-medium text-gray-700 mb-2">After submission, you can see:</p>
                    <ul class="list-disc list-inside text-sm text-gray-600 space-y-1">
                        <li>A green checkmark and submission date</li>
                        <li><strong>Score</strong> (once graded by the tutor)</li>
                        <li><strong>Feedback</strong> from the tutor</li>
                    </ul>
                </div>

                <!-- Materials -->
                <div class="guide-card bg-gray-50 rounded-lg p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-folder-open text-blue-600 mr-2"></i>4. Accessing Learning Materials
                    </h3>
                    <p class="text-gray-600 mb-3">Download and review materials shared by your tutors.</p>
                    <ol class="space-y-2">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">Go to <strong>"Materials"</strong> in the navigation menu.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">Browse through the available materials. Each entry shows the <strong>Title</strong>, <strong>File Type</strong> (PDF, DOC, etc.), <strong>Class</strong>, <strong>Description</strong>, <strong>File Size</strong>, and upload date.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">Click the <strong>"Download"</strong> button to open or save the file.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">4.</span>
                            <span class="text-gray-600">For resources kept in Google Drive (videos, PDFs, documents), open <strong>My Learning &rarr; Class Library</strong>. Each resource sits under its class &mdash; click the <strong>title</strong> to open it in a new tab, and read the description to see what it is.</span>
                        </li>
                    </ol>
                    <div class="tip-box mt-3">
                        <p class="text-sm text-gray-700"><strong>💡 Tip:</strong> only the title is visible &mdash; the link itself stays in the background and opens in a new tab, so you never have to copy an address.</p>
                    </div>
                </div>

                <!-- Join Virtual Class -->
                <div class="guide-card bg-gray-50 rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-video text-orange-700 mr-2"></i>5. Joining a Virtual Class
                    </h3>
                    <p class="text-gray-600 mb-3">When a tutor schedules a class with a meeting link:</p>
                    <ol class="space-y-2">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">Go to your <strong>Dashboard</strong> or <strong>My Classes</strong> page.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">Find the upcoming session with a green <strong>"Join"</strong> button.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">Click <strong>"Join"</strong> or <strong>"Join Class"</strong> — the meeting link will open in a new tab.</span>
                        </li>
                    </ol>
                    <div class="info-box mt-4">
                        <p class="text-sm text-gray-700"><strong>📌 Note:</strong> Sessions that haven't started yet will show as "Scheduled", and completed ones will show as "Completed". The Join button is only available for scheduled sessions with a meeting link.</p>
                    </div>
                </div>

                <!-- Learning Goals -->
                <div class="guide-card bg-gray-50 rounded-lg p-6 mt-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-bullseye text-orange-700 mr-2"></i>6. Learning Goals
                    </h3>
                    <p class="text-gray-600 mb-2">
                        Goals your tutor set — and the school shared with you — appear on your dashboard under
                        <strong>Goals shared with you</strong>, and in full on <strong>My Learning → Learning Goals</strong>.
                    </p>
                    <ul class="list-disc list-inside text-sm text-gray-600 space-y-1">
                        <li>Each goal shows what you are aiming for, the class and term, and any attachment from your tutor.</li>
                        <li>Only goals the school has chosen to share with learners appear here.</li>
                        <li>Use the goals as your checklist for the term — tick them off with your tutor in class.</li>
                    </ul>
                </div>
            </section>
            @endif

            <!-- ========== FOR PARENTS ========== -->
            @if($guideIsParent)
            <section id="for-parents" class="guide-section bg-white rounded-xl shadow-md p-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    <i class="fas fa-users text-sun-ink mr-2"></i>For Parents / Guardians
                </h2>
                <p class="text-gray-600 mb-6">
                    As a <strong>Parent or Guardian</strong>, you can monitor your child's academic progress, view their
                    attendance records, check assignment scores, see upcoming class schedules, <strong>record the fees you
                    have paid</strong> (the school verifies them with the bank) and send a private message to the school's
                    CEO or an administrator — all from your dashboard.
                </p>

                <div class="info-box mb-6">
                    <p class="text-sm text-gray-700">
                        <strong>📌 How Parent Accounts Work:</strong> When a Learner registers with parent details, a parent 
                        account is automatically created. Login credentials are sent to the parent's email. You'll then be 
                        able to log in and see your child's activities.
                    </p>
                </div>

                <!-- Parent Dashboard -->
                <div class="guide-card bg-gray-50 rounded-lg p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-tachometer-alt text-blue-600 mr-2"></i>1. Parent Dashboard
                    </h3>
                    <p class="text-gray-600 mb-3">
                        When you log in, your dashboard displays cards for each child linked to your account. 
                        Each card includes:
                    </p>
                    <ul class="list-disc list-inside text-gray-600 space-y-1 mb-3">
                        <li>Your child's <strong>Name</strong>, <strong>Grade Level</strong>, <strong>Email</strong> and <strong>Phone</strong></li>
                        <li>A <strong>This week</strong> panel listing your child's sessions for the current week (subject, day, time and status); <strong>View schedule</strong> opens the same week in full</li>
                        <li>Clickable counters: <strong>This Week's Sessions</strong>, <strong>Assignments Pending</strong>,
                            <strong>Assignments Completed</strong>, <strong>Materials Shared</strong> and <strong>Learning Goals</strong></li>
                        <li>An <strong>attendance rate</strong> with the number of sessions attended</li>
                        <li>A <strong>fees line</strong> — verified amount, outstanding balance and any pending submissions — that opens <strong>Fees &amp; Payments</strong></li>
                        <li>An orange <strong>"N missed"</strong> badge whenever a tutor has marked your child absent</li>
                        <li>A <strong>"View Full Details"</strong> button that opens the child's report</li>
                        <li>A <strong>"Message the School"</strong> button (with an orange badge when the school has replied unread)</li>
                    </ul>
                    <div class="tip-box">
                        <p class="text-sm text-gray-700"><strong>💡 Tip:</strong> Tap any counter to jump straight to that list — for example, tap <strong>Assignments Pending</strong> to see exactly which assignments are outstanding.</p>
                    </div>
                </div>

                <!-- View Child Progress -->
                <div class="guide-card bg-gray-50 rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-chart-line text-green-600 mr-2"></i>2. Viewing Your Child's Progress
                    </h3>
                    <p class="text-gray-600 mb-3">
                        Tap any counter on a child's card — or <strong>"View Full Details"</strong> — to open that child's report.
                        The report is split into tabs:
                    </p>

                    <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4 mb-4">
                        <div class="bg-white border rounded-lg p-4">
                            <h4 class="font-semibold text-gray-800 mb-2 flex items-center">
                                <i class="fas fa-clipboard-check text-blue-500 mr-2"></i>Attendance
                            </h4>
                            <p class="text-sm text-gray-600">A table showing each class date, the class name, and the attendance status:
                                <span class="text-green-600">Present</span>, 
                                <span class="text-sun-ink">Late</span>, 
                                <span class="text-blue-600">Excused</span>, or 
                                <span class="text-orange-700">Absent</span>.
                            </p>
                        </div>
                        <div class="bg-white border rounded-lg p-4">
                            <h4 class="font-semibold text-gray-800 mb-2 flex items-center">
                                <i class="fas fa-tasks text-green-500 mr-2"></i>Assignments
                            </h4>
                            <p class="text-sm text-gray-600">Two tabs: <strong>Pending</strong> (not submitted yet — overdue ones in orange)
                                and <strong>Completed</strong> (submitted date, score, status and the tutor's feedback).</p>
                        </div>
                        <div class="bg-white border rounded-lg p-4">
                            <h4 class="font-semibold text-gray-800 mb-2 flex items-center">
                                <i class="fas fa-calendar text-orange-700 mr-2"></i>Class Schedule
                            </h4>
                            <p class="text-sm text-gray-600">Opens on <strong>this week</strong> by default, with the subject and tutor of each session.
                                Use <strong>Previous week</strong> / <strong>Next week</strong> to browse, or <strong>All sessions</strong> for the full history.</p>
                        </div>
                        <div class="bg-white border rounded-lg p-4">
                            <h4 class="font-semibold text-gray-800 mb-2 flex items-center">
                                <i class="fas fa-folder-open text-blue-500 mr-2"></i>Materials
                            </h4>
                            <p class="text-sm text-gray-600">Every material shared with your child's classes — title, class,
                                tutor, size and date — with a <strong>Download</strong> button.</p>
                        </div>
                        <div class="bg-white border rounded-lg p-4">
                            <h4 class="font-semibold text-gray-800 mb-2 flex items-center">
                                <i class="fas fa-calendar-times text-orange-700 mr-2"></i>Missed Classes
                            </h4>
                            <p class="text-sm text-gray-600">Sessions your child was marked <span class="text-orange-700">Absent</span>
                                for, with the class, date and any tutor note. Past sessions the tutor has not marked yet are shown
                                separately, so unrecorded sessions are never counted as missed.</p>
                        </div>
                    </div>

                    <div class="tip-box">
                        <p class="text-sm text-gray-700"><strong>💡 Tip:</strong> If you have multiple children, each one has their own report. An orange <strong>"N missed"</strong> badge on the dashboard means a tutor has marked that child absent — open the <strong>Attendance</strong> tab to see exactly which sessions were missed.</p>
                    </div>
                </div>

                <!-- Parent Fees & Payments -->
                <div class="guide-card bg-gray-50 rounded-lg p-6 mt-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-file-invoice-dollar text-orange-700 mr-2"></i>3. Fees &amp; Payments
                    </h3>
                    <p class="text-gray-600 mb-3">
                        You record the payments you have made; the school checks the bank and confirms them. A parent paying
                        for two or three children can do it all from one screen.
                    </p>
                    <ol class="space-y-2 mb-3">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">Open <strong>Finance → Fees &amp; Payments</strong> (or the fee line on your child's dashboard card) and click <strong>"Record a payment"</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">
                                Add a row for each payment: choose the <strong>child</strong>, what the money is for
                                (<strong>tuition</strong>, <strong>registration</strong>, <strong>materials</strong> or
                                <strong>other</strong>), the <strong>class</strong> it belongs to, the amount and an optional
                                <strong>purpose</strong> in your own words. One transfer can cover several children and classes
                                &mdash; tuition for one child and registration for another in the same submission. Pick any
                                class, even one your child has not started yet.
                            </span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">
                                Pay by <strong>bank transfer</strong>:
                                <span class="mt-1 block text-xs text-gray-600">
                                    <span class="block">The school accounts are listed with a <strong>Copy</strong> button. Transfer the exact amount, then pick the account you used (this is required).</span>
                                    <span class="block">The school is online-only, so <strong>cash is not accepted</strong>; <strong>Card</strong> stays disabled until Paystack is connected.</span>
                                </span>
                                Then enter the <strong>total fee</strong> (if you know it), the <strong>amount paid now</strong>, the <strong>reference</strong> (the transfer narration), attach the receipt (PDF or image, 5 MB) and click <strong>"Submit for verification"</strong>.
                            </span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">4.</span>
                            <span class="text-gray-600">The payment shows as <strong>Pending verification</strong> — the CEO checks transfers against the bank statement and cash against the cash book. Verified money reduces the balance, and a fee whose balance reaches zero is marked <strong>Payment complete</strong>.</span>
                        </li>
                    </ol>
                    <div class="tip-box">
                        <p class="text-sm text-gray-700"><strong>💡 Tip:</strong> If the school cannot match a payment with the bank or cash book, it is marked <strong>Rejected</strong> and the reason is shown next to it — correct the details and submit it again. Receipts stay private: only you and the school can download them. The <strong>Finance → Fees &amp; Payments</strong> page also lists the school's active bank accounts, so you can pay before you start a record.</p>
                    </div>
                </div>

                <!-- Parent Messaging -->
                <div class="guide-card bg-gray-50 rounded-lg p-6 mt-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        <i class="fas fa-comments text-blue-600 mr-2"></i>4. Messaging the School
                    </h3>
                    <p class="text-gray-600 mb-3">
                        You can contact the school directly from inside the app — no external email needed. Messages are
                        private between you and the person you are talking to.
                    </p>
                    <ol class="space-y-2 mb-3">
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">1.</span>
                            <span class="text-gray-600">Click <strong>"Message the School"</strong> on your dashboard, or <strong>"Messages"</strong> in the navigation menu.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">2.</span>
                            <span class="text-gray-600">Under <strong>"School Administration"</strong>, pick the <strong>CEO</strong> or an <strong>administrator</strong> from the list.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">3.</span>
                            <span class="text-gray-600">Type your message (up to <strong>2,000 characters</strong>) and click <strong>"Send"</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2 text-sm">
                            <span class="text-blue-600 font-bold">4.</span>
                            <span class="text-gray-600">Replies appear in the same conversation thread. An orange <strong>"n new"</strong> badge shows unread replies, and the school also receives a notification in their bell menu.</span>
                        </li>
                    </ol>
                    <div class="tip-box">
                        <p class="text-sm text-gray-700"><strong>💡 Tip:</strong> Open a conversation to read it — messages are marked as read automatically, so the unread badges clear as soon as you open the thread.</p>
                    </div>
                </div>
            </section>
            @endif

            <!-- ========== MESSAGES ========== -->
            <section id="messages" class="guide-section bg-white rounded-xl shadow-md p-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    <i class="fas fa-comments text-blue-600 mr-2"></i>Messages — everyone connected to the school
                </h2>
                <p class="text-gray-600 mb-4">
                    The <strong>Messages</strong> feature gives every role a private, in-app channel. Messages stay inside
                    Excellent Scholars Hub, so there is a clear record of every conversation for both sides. Administrators
                    can also send one message to a whole category — see <a href="#broadcasts" class="text-blue-700 underline">Broadcasts</a>.
                </p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div class="bg-gray-50 border rounded-lg p-4">
                        <h4 class="font-semibold text-gray-800 mb-2 flex items-center">
                            <i class="fas fa-users text-orange-700 mr-2"></i> Who can message
                        </h4>
                        <ul class="list-disc list-inside text-sm text-gray-600 space-y-1">
                            @if($guideIsParent)
                            <li><strong>Parents/Guardians</strong> can message the <strong>CEO</strong> and every <strong>administrator</strong>.</li>
                            @elseif($guideIsLearner)
                            <li><strong>Learners</strong> can message the school and their own <strong>tutors</strong>.</li>
                            @elseif($guideIsTutor)
                            <li><strong>Tutors</strong> can message the school and the <strong>learners in their classes</strong>.</li>
                            @elseif($guideIsAdmin)
                            <li><strong>CEO</strong> and <strong>administrators</strong> can message parents, tutors, learners and each other.</li>
                            @endif
                        </ul>
                    </div>
                    <div class="bg-gray-50 border rounded-lg p-4">
                        <h4 class="font-semibold text-gray-800 mb-2 flex items-center">
                            <i class="fas fa-bell text-blue-600 mr-2"></i> Notifications built in
                        </h4>
                        <ul class="list-disc list-inside text-sm text-gray-600 space-y-1">
                            <li>Every message creates a notification for the recipient.</li>
                            <li>The <strong>Messages</strong> menu item shows an orange unread count badge.</li>
                            <li>Opening a conversation marks incoming messages as read.</li>
                        </ul>
                    </div>
                </div>

                @if($guideIsParent)
                <h3 class="text-lg font-semibold text-gray-700 mb-3">For Parents — Starting a Conversation</h3>
                <ol class="space-y-2 mb-6">
                    <li class="flex items-start gap-2 text-sm">
                        <span class="text-blue-600 font-bold">1.</span>
                        <span class="text-gray-600">Click <strong>"Message the School"</strong> on your dashboard or <strong>"Messages"</strong> in the menu.</span>
                    </li>
                    <li class="flex items-start gap-2 text-sm">
                        <span class="text-blue-600 font-bold">2.</span>
                        <span class="text-gray-600">Choose the <strong>CEO</strong> (yellow badge) or an <strong>administrator</strong> (orange badge) from <strong>"School Administration"</strong>.</span>
                    </li>
                    <li class="flex items-start gap-2 text-sm">
                        <span class="text-blue-600 font-bold">3.</span>
                        <span class="text-gray-600">Write your question or update and click <strong>"Send"</strong>. Your message history stays on this page for reference.</span>
                    </li>
                </ol>
                @endif

                @if($guideIsTutor || $guideIsLearner)
                <h3 class="text-lg font-semibold text-gray-700 mb-3">Starting a conversation</h3>
                <ol class="space-y-2 mb-6">
                    <li class="flex items-start gap-2 text-sm">
                        <span class="text-blue-600 font-bold">1.</span>
                        <span class="text-gray-600">Click <strong>"Messages"</strong> in the menu — the orange badge shows unread replies.</span>
                    </li>
                    <li class="flex items-start gap-2 text-sm">
                        <span class="text-blue-600 font-bold">2.</span>
                        <span class="text-gray-600">Pick a contact: {{ $guideIsLearner ? 'the school, or one of your own tutors' : 'the school, or a learner in one of your classes' }}.</span>
                    </li>
                    <li class="flex items-start gap-2 text-sm">
                        <span class="text-blue-600 font-bold">3.</span>
                        <span class="text-gray-600">Write the message and click <strong>"Send"</strong>. Opening a thread marks it as read; replies stay in the same conversation.</span>
                    </li>
                </ol>
                @endif

                @if($guideIsAdmin)
                <h3 class="text-lg font-semibold text-gray-700 mb-3">For the CEO / Administrators — Replying to Parents</h3>
                <ol class="space-y-2 mb-4">
                    <li class="flex items-start gap-2 text-sm">
                        <span class="text-blue-600 font-bold">1.</span>
                        <span class="text-gray-600">Click <strong>"Messages"</strong> in the admin menu — an orange badge shows how many unread parent messages you have.</span>
                    </li>
                    <li class="flex items-start gap-2 text-sm">
                        <span class="text-blue-600 font-bold">2.</span>
                        <span class="text-gray-600">Under <strong>"Parents &amp; Guardians"</strong>, the list shows each parent's last message preview, when it was sent, and their unread count.</span>
                    </li>
                    <li class="flex items-start gap-2 text-sm">
                        <span class="text-blue-600 font-bold">3.</span>
                        <span class="text-gray-600">Open a parent to read the full thread (messages are marked read), then reply in the box at the bottom.</span>
                    </li>
                    <li class="flex items-start gap-2 text-sm">
                        <span class="text-blue-600 font-bold">4.</span>
                        <span class="text-gray-600">The admin dashboard also shows an <strong>"Unread Messages"</strong> card linking straight to your inbox.</span>
                    </li>
                </ol>

                <div class="info-box">
                    <p class="text-sm text-gray-700">
                        <strong>📌 Note:</strong> Administrators and the CEO share the parent inbox — if a parent writes to
                        one administrator, that administrator can reply in the same thread. Only active accounts appear in
                        the contact list, so deactivated users cannot start or receive conversations.
                    </p>
                </div>
                @endif
            </section>

            <!-- ========== NOTIFICATIONS ========== -->
            <section id="notifications" class="guide-section bg-white rounded-xl shadow-md p-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    <i class="fas fa-bell text-blue-600 mr-2"></i>Notifications
                </h2>
                <p class="text-gray-600 mb-4">
                    The notification system keeps everyone informed. Administrators can send information, reminders, 
                    and alerts. All users receive and manage their notifications in one place.
                </p>
                <h3 class="text-lg font-semibold text-gray-700 mb-3">Notification Types</h3>
                <ul class="list-disc list-inside text-gray-600 space-y-2 mb-4">
                    <li><strong>Information</strong> (<i class="fas fa-info-circle text-blue-600"></i> blue badge) &mdash; general news the recipient should know. No action required.</li>
                    <li><strong>Reminder</strong> (<i class="fas fa-clock text-sun-ink"></i> amber badge) &mdash; a nudge about something still to be done, usually with a deadline.</li>
                    <li><strong>Alert</strong> (<i class="fas fa-exclamation-triangle text-orange-700"></i> orange badge) &mdash; urgent or exceptional news that needs immediate attention.</li>
                    <li><strong>Message</strong> (grey badge) &mdash; created automatically when someone sends you a direct message; administrators cannot pick it.</li>
                </ul>



                <h3 class="text-lg font-semibold text-gray-700 mb-3">How to Access Notifications</h3>
                <ul class="list-disc list-inside text-gray-600 space-y-2 mb-4">
                    <li>Click the <strong>Notifications</strong> link in the navigation menu (available to all logged-in users).</li>
                    <li>Administrators can also access the <strong>Notifications</strong> section under the admin menu to send notifications.</li>
                </ul>

                <h3 class="text-lg font-semibold text-gray-700 mb-3">Managing Your Notifications</h3>
                <ul class="list-disc list-inside text-gray-600 space-y-2 mb-4">
                    <li><strong>Unread notifications</strong> are highlighted with a coloured left border that matches the type (blue, amber or orange)</li>
                    <li>Use the <strong>All</strong>, <strong>Information</strong>, <strong>Reminder</strong> and <strong>Alert</strong> tabs at the top of the page to show only one type</li>
                    <li>Click <strong>"Mark read"</strong> on individual notifications to dismiss them</li>
                    <li>Use <strong>"Mark all as read"</strong> to clear all notifications at once</li>
                </ul>

                <h3 class="text-lg font-semibold text-gray-700 mb-3">Message Notifications</h3>
                <ul class="list-disc list-inside text-gray-600 space-y-2">
                    <li>When a parent messages the school (or the school replies), the recipient gets a notification titled <strong>"New message from …"</strong> with a preview of the first 140 characters.</li>
                    <li>The <strong>Messages</strong> menu item separately shows an orange count of unread conversations.</li>
                    <li>The two counters are independent: opening a thread clears the Messages badge, while the notification itself is cleared with <strong>"Mark read"</strong> or <strong>"Mark all as read"</strong> in your Notifications page.</li>
                </ul>
            </section>

            <!-- ========== PAYMENTS, PART PAYMENTS & RECEIPTS ========== -->
            @if($guideIsParent || $guideIsCeo)
            <section id="payments" class="guide-section bg-white rounded-xl shadow-md p-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    <i class="fas fa-file-invoice-dollar text-orange-700 mr-2"></i>Payments, part payments &amp; receipts
                </h2>
                <div class="warning-box">
                    @if($guideIsParent)
                        <strong>You record it, the school confirms it.</strong> Submit what you paid and upload the receipt;
                        the <strong>CEO</strong> checks the bank statement (transfer) or the cash book (cash) and verifies it.
                        Only verified installments reduce the balance.
                    @else
                        <strong>Two screens, one flow.</strong> Parents record what they paid and upload the receipt; you
                        check the bank statement (transfer) or the cash book (cash) and verify it. Administrators still
                        cannot open any payment screen — the menu item and every payment URL stay closed to them.
                    @endif
                </div>

                @if($guideIsParent)
                <h3 class="text-lg font-semibold text-gray-700 mb-3 mt-6">Step 1 — record your payment</h3>
                <ol class="space-y-2 mb-4">
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">1.</span><span class="text-gray-600">Open <strong>Finance → Fees &amp; Payments</strong> and click <strong>Record a payment</strong>.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">2.</span><span class="text-gray-600">Add a row for each payment (only your own children are listed): the <strong>child</strong>, whether it is <strong>tuition</strong>, <strong>registration</strong>, <strong>materials</strong> or <strong>other</strong>, the <strong>class</strong> it belongs to, the amount and an optional <strong>purpose</strong> in your own words. One submission can pay for several children and classes &mdash; for example tuition for one child and registration for another. Pick any class, even one your child has not started yet.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">3.</span><span class="text-gray-600">Choose the <strong>payment type</strong> and <strong>term</strong>; each row takes the <strong>amount paid now</strong> and, if known, the <strong>total fee</strong>. A single installment can never be larger than the total fee.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">4.</span><span class="text-gray-600">Pay by <strong>bank transfer</strong> — the school accounts are listed with a copy button, and you must pick the one you used (cash is not accepted, as the school is online-only; card stays disabled as <em>coming soon</em> until Paystack is connected). Then add the reference (the transfer narration), the date and the <strong>receipt or teller slip</strong> (PDF or image, up to 5 MB).</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">5.</span><span class="text-gray-600">On submit the record is stored as <strong>Pending verification</strong> — you can never mark your own payment as paid.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">6.</span><span class="text-gray-600">The school is notified: <em>"Payment awaiting verification"</em>, with the total amount and every child and fee it covers.</span></li>
                </ol>
                @endif

                @if($guideIsCeo)
                <h3 class="text-lg font-semibold text-gray-700 mb-3">Step 2 — the CEO verifies it against the bank</h3>
                <ol class="space-y-2 mb-6">
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">1.</span><span class="text-gray-600">Open <strong>Finance → Payments</strong> and click <strong>Awaiting verification</strong> to see the queue.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">2.</span><span class="text-gray-600">Compare the amount, date and reference with the bank statement for a transfer (the record shows the account it was paid into) — or with the cash book for cash. The parent's receipt is downloadable from the record.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">3.</span><span class="text-gray-600">Money is there → click <strong>Payment received</strong>. The installment becomes <strong>Verified</strong> (status <em>completed</em>), the fee balance drops with it, and a zero balance marks the learner's fee <strong>Payment complete</strong>.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">4.</span><span class="text-gray-600">If the parent <strong>paid ahead</strong> for a class the child has not been enrolled in yet, the record shows <strong>Paid ahead — not enrolled</strong> and an <strong>Enrol … in …</strong> button. Check the class still has a place and click it to add the learner — the parent is notified and the child appears on the class list straight away.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">5.</span><span class="text-gray-600">Money is not there → open the record, use <strong>Cannot match it in the bank?</strong>, type the reason and click <strong>Reject payment</strong>. The parent is notified, the record turns <strong>Rejected</strong> and the balance is untouched.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">6.</span><span class="text-gray-600">Both actions stamp <strong>who verified or rejected it and when</strong>, shown in the <em>Check</em> column and on the detail page.</span></li>
                </ol>
                @endif

                @if($guideIsParent)
                <p class="text-gray-600 mb-6">
                    To add another part payment for the same fee, submit again with the same child, term and class.
                    Every record is one installment; the balance updates automatically once it is verified.
                </p>
                @endif

                @if($guideIsCeo)
                <h3 class="text-lg font-semibold text-gray-700 mb-3">Reading the CEO payments screen</h3>
                <ul class="list-disc list-inside text-gray-600 space-y-1 mb-6">
                    <li><strong>Total Recorded</strong> — everything verified (completed), across all fees.</li>
                    <li><strong>Pending</strong> — money parents reported that is still waiting for the bank check; the tile counts the submissions.</li>
                    <li><strong>Outstanding</strong> — the remaining balance of every fee, worked out per learner, term and class.</li>
                    <li><strong>Receipts Uploaded</strong> — how many records have a downloadable receipt.</li>
                    <li>The <strong>Check</strong> column holds the <strong>Payment received</strong> button for pending rows and, afterwards, who verified or rejected the record and when.</li>
                    <li>Use the filters (learner, term, class, status, <strong>method</strong>) and click <strong>Filter</strong>; <strong>Reset</strong> clears them.</li>
                </ul>

                <p class="text-gray-600 mb-6">
                    <strong>Where the money went.</strong> A transfer shows the school account it was paid into
                    (for example <em>GTBank · 0123456789</em>); cash shows the school office. Those details are saved
                    with the payment, so renaming, switching off or deleting an account later never rewrites history.
                    Maintain the accounts under <strong>Finance → Bank accounts</strong>.
                </p>
                @endif

                @if($guideIsParent)
                <h3 class="text-lg font-semibold text-gray-700 mb-3">What the parent sees</h3>
                <ul class="list-disc list-inside text-gray-600 space-y-1 mb-6">
                    <li>Each child has a card per fee (<em>term · class</em>) with the total fee, the verified amount, the balance and a progress bar.</li>
                    <li><strong>Pending verification</strong> — submitted, waiting for the CEO; it never reduces the balance yet.</li>
                    <li><strong>Verified</strong> — confirmed by the school; it counts towards the fee immediately.</li>
                    <li><strong>Rejected</strong> — the reason is shown next to the record so you can correct and resubmit.</li>
                    <li><strong>Payment complete</strong> — a green badge appears as soon as the fee's balance reaches zero.</li>
                </ul>
                @endif

                @if($guideIsCeo)
                <h3 class="text-lg font-semibold text-gray-700 mb-3">The payment detail page</h3>
                <p class="text-gray-600 mb-3">
                    Click any reference number to open it. You get the full record, the pending bank-check panel with the
                    verify and reject actions, the fee balance with a progress bar, the receipt download, and the
                    <strong>installment history</strong> for that same fee with the current record highlighted.
                </p>
                @endif

                <div class="tip-box">
                    <strong>Receipts are private.</strong> They are stored outside the public folders.
                    @if($guideIsParent)
                        Only you and the school can download the receipts you upload for your own children.
                    @else
                        You can download every receipt from the payment screens.
                    @endif
                </div>
            </section>
            @endif


            <!-- ========== LEARNING GOALS ========== -->
            @if($guideIsAdmin || $guideIsTutor || $guideIsParent || $guideIsLearner)
            <section id="learning-goals" class="guide-section bg-white rounded-xl shadow-md p-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    <i class="fas fa-bullseye text-orange-700 mr-2"></i>Learning goals
                </h2>
                <p class="text-gray-600 mb-4">
                    @if($guideIsParent)
                        Your child's tutor records what they are working towards. The school decides which goals are
                        shared with parents — nothing reaches you automatically.
                    @elseif($guideIsTutor)
                        You record what each learner is working towards. Administrators and the CEO review those goals and
                        decide which ones are shared with the parent, the learner and/or you — nothing reaches a parent or
                        learner automatically.
                    @elseif($guideIsLearner)
                        Your tutor records what you are working towards. The school reviews those goals and decides which
                        ones you can see — they then appear on your dashboard and in <strong>My Learning → Learning Goals</strong>.
                    @else
                        Tutors write what each learner is working towards. You review those goals and choose <strong>individual
                        parents, learners and tutors</strong> to share each one with &mdash; or share it with everyone the goal
                        is about &mdash; and nothing reaches them automatically.
                    @endif
                </p>

                @if($guideIsTutor)
                <h3 class="text-lg font-semibold text-gray-700 mb-3">For tutors — uploading a goal</h3>
                <ol class="space-y-2 mb-6">
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">1.</span><span class="text-gray-600">Open <strong>Goals</strong> in the menu and click <strong>New goal</strong>.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">2.</span><span class="text-gray-600">Write the goal in the large <strong>Goal</strong> box &mdash; up to 5,000 characters, so the whole wording fits, not just a heading.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">3.</span><span class="text-gray-600">Optional: click <strong>Improve wording (free AI)</strong>. The free LanguageTool assistant fixes spelling, grammar and phrasing and puts the corrected text back in the box for you to review.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">4.</span><span class="text-gray-600">Choose the <strong>class</strong> the goal is for — only the classes you teach are listed, so every parent, learner and tutor who receives the goal can see which class it belongs to. Then add the <strong>term</strong> if you wish, attach a PDF, Word document or image (maximum 8 MB) and click <strong>Save goal</strong>.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">5.</span><span class="text-gray-600">The sharing column shows <strong>Pending review</strong> until the school shares it.</span></li>
                </ol>
                <div class="warning-box">
                    You can delete a goal you uploaded at any time. Deleting it also removes the attachment and takes it
                    away from any parent who could already see it.
                </div>
                @endif

                @if($guideIsAdmin)
                <h3 class="text-lg font-semibold text-gray-700 mb-3 mt-6">For administrators and the CEO — sharing</h3>
                <ol class="space-y-2 mb-6">
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">1.</span><span class="text-gray-600">Open <strong>Goals</strong> in the admin menu. The tiles show all goals, how many are shared with parents, learners and tutors, and how many are awaiting review.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">2.</span><span class="text-gray-600">Filter by tutor or by sharing status if the list is long.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">3.</span><span class="text-gray-600">Open <strong>Choose people</strong> in the sharing column. Tick the <strong>individual parents</strong>, <strong>learners</strong> and <strong>tutors</strong> who should receive the goal (hold Ctrl/Cmd to pick several), or tick <em>Every parent/learner/tutor the goal is about</em> to share it more widely, then click <strong>Save sharing</strong>. Picking people by name never ticks those <em>Every …</em> boxes &mdash; the boxes stay exactly as you left them.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">4.</span><span class="text-gray-600">The chips beside the form show exactly who has the goal: one chip per person picked by name, plus an <strong>All parents / All learners / All tutors</strong> chip only for the roles you ticked <em>Every …</em> on. <strong>Last shared</strong> records who shared it and when. Unticking everyone withdraws it.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">5.</span><span class="text-gray-600">Use the <strong>Shared with chosen people</strong> filter to list every individually shared goal.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">6.</span><span class="text-gray-600">Goals can be up to 5,000 characters. The list shows the opening lines with a <strong>&ldquo;Read the full goal&rdquo;</strong> toggle &mdash; click it to open the whole text without leaving the page. The tutor who wrote the goal and everyone it was shared with read the full text on their own pages.</span></li>
                </ol>
                @endif

                @if($guideIsParent)
                <h3 class="text-lg font-semibold text-gray-700 mb-3">For parents — where to find them</h3>
                <p class="text-gray-600 mb-3">
                    Goals the school shares with you appear straight away in the <strong>Learning goals shared with you</strong>
                    panel on the parent dashboard — the latest five, with the child, class, term, tutor and any attachment.
                    Open a child and choose the <strong>Learning Goals</strong> tab (the orange counter) for that child's
                    complete list. Only goals the school shared with you (by name, or with all parents of that class) appear.
                </p>
                @endif

                @if($guideIsTutor)
                <h3 class="text-lg font-semibold text-gray-700 mb-3">For tutors — goals shared with you</h3>
                <p class="text-gray-600">
                    The bottom of the <strong>Goals</strong> screen lists goals another tutor wrote and the school shared
                    with you, including who shared it and when.
                </p>
                @endif

                @if($guideIsLearner)
                <h3 class="text-lg font-semibold text-gray-700 mb-3">For learners — where to find them</h3>
                <p class="text-gray-600">
                    Goals shared with you appear under <strong>Goals shared with you</strong> on your dashboard (the
                    latest three) and in full under <strong>My Learning → Learning Goals</strong>. Each card shows the
                    target, the class and term, and any attachment the tutor added.
                </p>
                @endif
            </section>
            @endif


            <!-- ========== CATEGORISED MESSAGES / BROADCASTS ========== -->
            @if($guideIsAdmin)
            <section id="broadcasts" class="guide-section bg-white rounded-xl shadow-md p-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    <i class="fas fa-bullhorn text-orange-700 mr-2"></i>Categorised messages (broadcasts)
                </h2>
                <p class="text-gray-600 mb-4">
                    Instead of writing to one parent at a time, administrators and the CEO can send the same message to a
                    whole category: <strong>Parents</strong>, <strong>Tutors</strong>, <strong>Students</strong>,
                    <strong>a single class</strong>, or <strong>everyone</strong>. Each recipient gets a private copy in their
                    inbox plus a notification — and can reply privately.
                </p>

                <h3 class="text-lg font-semibold text-gray-700 mb-3">Sending a categorised message</h3>
                <ol class="space-y-2 mb-6">
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">1.</span><span class="text-gray-600">Go to <strong>Messages → Message a category</strong> (or <strong>Broadcasts → New message</strong>).</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">2.</span><span class="text-gray-600">Choose the audience. The card shows how many active accounts will receive it.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">3.</span><span class="text-gray-600">For <strong>A single class</strong>, pick the class. The message reaches the learners, their linked parents and the class tutor.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">4.</span><span class="text-gray-600">Type the message (maximum 2,000 characters) and click <strong>Send message</strong>.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">5.</span><span class="text-gray-600">The confirmation tells you exactly how many recipients were reached.</span></li>
                </ol>

                <h3 class="text-lg font-semibold text-gray-700 mb-3">Tracking what you sent</h3>
                <ul class="list-disc list-inside text-gray-600 space-y-1 mb-6">
                    <li><strong>Broadcasts</strong> lists every send with its audience, message preview, recipient count and how many copies have been read.</li>
                    <li>The three tiles count broadcasts sent, delivered copies and unread copies.</li>
                    <li>Replies from recipients arrive as normal one-to-one conversations in <strong>Messages</strong>.</li>
                </ul>

                <h3 class="text-lg font-semibold text-gray-700 mb-3">Reading a message as a tutor or learner</h3>
                <p class="text-gray-600 mb-3">
                    Tutors and learners now have their own <strong>Messages</strong> menu (with an unread badge). Learners can
                    message the school and their own tutors; tutors can message the school and the learners in their classes.
                    Anything sent to a category appears in the same inbox.
                </p>

                <div class="info-box">
                    <strong>Filtering contacts:</strong> administrators can switch between <strong>Everyone</strong>,
                    <strong>Parents / Guardians</strong>, <strong>Tutors</strong> and <strong>Students</strong> at the top of the inbox.
                    A badge shows how many broadcasts you have sent.
                </div>
            </section>
            @endif


            <!-- ========== DASHBOARD EXTRAS ========== -->
            <section id="dashboard-extras" class="guide-section bg-white rounded-xl shadow-md p-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    <i class="fas fa-sun text-orange-700 mr-2"></i>Dashboard extras
                </h2>

                @if($guideIsLearner)
                <h3 class="text-lg font-semibold text-gray-700 mb-3">Now / Up next panel</h3>
                <p class="text-gray-600 mb-3">
                    The very top of the learner dashboard now highlights the class that matters right now:
                </p>
                <ul class="list-disc list-inside text-gray-600 space-y-1 mb-6">
                    <li><strong>Live now</strong> (orange panel) — a session has already started and has not ended yet. Click <strong>Join class</strong> to open the meeting link.</li>
                    <li><strong>Up next</strong> (blue panel) — no session is running, so the nearest future session is shown with how long until it starts.</li>
                    <li>If no meeting link has been added yet the panel says so, and the session still appears in <strong>Upcoming Sessions</strong> below.</li>
                </ul>
                @endif

                <h3 class="text-lg font-semibold text-gray-700 mb-3">Affirmation of the day</h3>
                <p class="text-gray-600 mb-3">
                    Every dashboard (administrator, tutor, learner and parent) carries a short encouragement card with the
                    date. The message changes automatically each day, so there is nothing to set up.
                </p>

                @if($guideIsAdmin)
                <h3 class="text-lg font-semibold text-gray-700 mb-3">Monthly classes per tutor</h3>
                <ol class="space-y-2 mb-4">
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">1.</span><span class="text-gray-600">Open the <strong>Admin</strong> or <strong>CEO dashboard</strong>.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">2.</span><span class="text-gray-600">In the <strong>Classes per tutor</strong> card, pick a month and click <strong>View</strong>.</span></li>
                    <li class="flex items-start gap-2 text-sm"><span class="text-blue-600 font-bold">3.</span><span class="text-gray-600">Each tutor gets a bar showing how many classes were <strong>completed</strong> out of the sessions scheduled that month; the strip below shows the last six months of completed classes.</span></li>
                </ol>
                <div class="tip-box">
                    The count is based on classes ticked as <strong>completed</strong>. Tick a past class in <strong>Schedules</strong> (or reopen a mistake) so the report matches what the tutor is paid for; scheduled-but-not-completed classes are shown for context only.
                </div>
                @endif

                <h3 class="text-lg font-semibold text-gray-700 mb-3 mt-6">Colours</h3>
                <p class="text-gray-600">
                    The platform uses the school colours: <strong>deep navy and royal blue</strong> for structure and main
                    actions, <strong>white</strong> for cards and content, <strong class="text-orange-700">orange</strong> for
                    actions, warnings and attention, and <strong class="text-sun-ink">sun-yellow</strong> for highlights and
                    today's classes. <strong>Red is not used anywhere in the interface.</strong>
                </p>
            </section>


            <!-- ========== FAQ & TROUBLESHOOTING ========== -->
            <section id="faq" class="guide-section bg-white rounded-xl shadow-md p-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    <i class="fas fa-question-circle text-blue-600 mr-2"></i>FAQ & Troubleshooting
                </h2>

                <div class="space-y-6">
                    @if($guideIsAdmin || $guideIsParent)
                    <div class="border-b pb-4">
                        <h3 class="font-semibold text-gray-800 mb-2">❓ A parent says they cannot see a learning goal.</h3>
                        <p class="text-gray-600 text-sm">Goals only reach people once an administrator or the CEO ticks <strong>Parent</strong>, <strong>Learner</strong> and/or <strong>Tutor</strong> in the <strong>Share with</strong> column on the Learning Goals screen (and clicks <strong>Save</strong>). Unticking a box withdraws the goal again — learners lose it from their dashboard and My Learning page immediately.</p>
                    </div>
                    @endif

                    @if($guideIsParent || $guideIsCeo)
                    <div class="border-b pb-4">
                        <h3 class="font-semibold text-gray-800 mb-2">❓ I paid but the fee still shows a balance.</h3>
                        <p class="text-gray-600 text-sm">Only <strong>verified</strong> installments count. A parent submission arrives as <strong>Pending verification</strong>: the CEO has to check the bank statement (transfer) or the cash book (cash) and click <strong>Payment received</strong> on <strong>Finance → Payments</strong> before the balance drops. Also make sure the new installment uses exactly the same child, term and class as the fee you are paying.</p>
                    </div>
                    @endif

                    @if($guideIsParent || $guideIsCeo)
                    <div class="border-b pb-4">
                        <h3 class="font-semibold text-gray-800 mb-2">❓ Where did the "Record Payment" button go?</h3>
                        <p class="text-gray-600 text-sm">It moved to the parent area. Parents open <strong>Finance → Fees &amp; Payments → Record a payment</strong>, because one parent paying for two or three children is quicker than the CEO entering every family. The CEO keeps the verification side: <strong>Finance → Payments → Payment received</strong> (or <strong>Reject</strong> with a reason). Before parents can transfer, add the school's accounts under <strong>Finance → Bank accounts</strong>.</p>
                    </div>
                    @endif

                    @if($guideIsCeo)
                    <div class="border-b pb-4">
                        <h3 class="font-semibold text-gray-800 mb-2">❓ Where do I add the bank account parents should pay into?</h3>
                        <p class="text-gray-600 text-sm">As the CEO, open <strong>Finance → Bank accounts</strong> and use <strong>Add an account</strong> (bank, account name, number and an optional note for parents). Active accounts appear on the parent payment form with a copy button. <strong>Switch off</strong> hides an account without losing its history; <strong>Delete</strong> removes it, but payments already recorded keep the name and number they were saved with. Administrators cannot open this screen.</p>
                    </div>
                    @endif

                    @if($guideIsParent || $guideIsCeo)
                    <div class="border-b pb-4">
                        <h3 class="font-semibold text-gray-800 mb-2">❓ Can parents pay by card?</h3>
                        <p class="text-gray-600 text-sm">Not yet — the <strong>Card</strong> option shows as <em>coming soon</em> and is powered by Paystack. Transfers and cash work today. Once the school's Paystack keys (<code>PAYSTACK_PUBLIC_KEY</code>, <code>PAYSTACK_SECRET_KEY</code>) are added, the card flow can be switched on; the bank-accounts screen shows whether Paystack is connected.</p>
                    </div>
                    @endif

                    @if($guideIsParent || $guideIsCeo)
                    <div class="border-b pb-4">
                        <h3 class="font-semibold text-gray-800 mb-2">❓ A parent says their payment is marked rejected.</h3>
                        <p class="text-gray-600 text-sm">The CEO could not match it with the bank statement (or the cash book for a cash payment). The reason is shown next to the record on the parent's <strong>Fees &amp; Payments</strong> screen and in their notifications. The parent should check the amount, date, account and reference (or upload a clearer receipt) and submit the payment again.</p>
                    </div>
                    @endif

                    @if($guideIsTutor || $guideIsAdmin)
                    <div class="border-b pb-4">
                        <h3 class="font-semibold text-gray-800 mb-2">❓ A tutor cannot see the Goals or Messages menu.</h3>
                        <p class="text-gray-600 text-sm">Those menus need an active tutor profile. If the account was created without one, ask an administrator to update the user's role on the Users screen — the tutor profile is created automatically.</p>
                    </div>
                    @endif
                    <div class="border-b pb-4">
                        <h3 class="font-semibold text-gray-800 mb-2">❓ I forgot my password. What should I do?</h3>
                        <p class="text-gray-600 text-sm">Click <strong>Forgot your password?</strong> on the sign-in page, enter your <strong>email or username</strong>, and follow the one-time link we send (valid for 60 minutes). Choose a new password and you are signed in straight away. For a child with no email, the link is emailed to their parent/guardian instead — a parent can also send it from the <strong>Children &amp; logins</strong> panel on their dashboard. If no email arrives after a few minutes, check your spam folder, then ask the school administrator to generate a reset link for you from <strong>Admin → Users</strong>.</p>
                    </div>

                    @if($guideIsAdmin)
                    <div class="border-b pb-4">
                        <h3 class="font-semibold text-gray-800 mb-2">❓ How do I reset another user's password?</h3>
                        <p class="text-gray-600 text-sm">Open <strong>Admin → Users</strong> and click <strong>Reset password</strong> on the user's row. When email is configured they receive the usual one-time link. If email is not configured (or the mail server is down), the page shows a one-time link you can copy and pass on privately — it expires in 60 minutes and works once. Inactive accounts must be activated first, and only the CEO can reset a CEO account.</p>
                    </div>
                    @endif

                    <div class="border-b pb-4">
                        <h3 class="font-semibold text-gray-800 mb-2">❓ I registered but can't log in.</h3>
                        <p class="text-gray-600 text-sm">Your account may not have been activated yet. Please contact an <strong>Administrator</strong> to verify and activate your account. Make sure you're using the correct email or username and password. Accounts created by the school sign in with the username on their welcome email.</p>
                    </div>

                    @if($guideIsParent)
                    <div class="border-b pb-4">
                        <h3 class="font-semibold text-gray-800 mb-2">❓ I'm a parent and I haven't received my login details.</h3>
                        <p class="text-gray-600 text-sm">Parent accounts are created automatically when a Learner registers with parent information, or by the school from <strong>Admin → Users</strong> (and <strong>Add child</strong> on a parent's page). Login details are sent to the parent's email. The <strong>Children &amp; logins</strong> panel on your dashboard shows every child's username and lets you send a one-time reset link to your own address. Check your spam/junk folder first; if you still haven't received anything, contact an <strong>Administrator</strong>.</p>
                    </div>
                    @endif

                    @if($guideIsLearner)
                    <div class="border-b pb-4">
                        <h3 class="font-semibold text-gray-800 mb-2">❓ How do I join a virtual class?</h3>
                        <p class="text-gray-600 text-sm">Go to your Dashboard or My Classes page, find the upcoming session with a <strong>"Join"</strong> or <strong>"Join Class"</strong> button, and click it. The meeting link will open in a new browser tab. Make sure you have the necessary software (Zoom, Google Meet, etc.) installed if required.</p>
                    </div>

                    <div class="border-b pb-4">
                        <h3 class="font-semibold text-gray-800 mb-2">❓ I can't submit my assignment.</h3>
                        <p class="text-gray-600 text-sm">Make sure you're uploading a supported file format (PDF, DOC, DOCX, images, etc.). Check that the file isn't too large. If the due date has passed, the assignment may still accept submissions — contact your tutor if you have issues.</p>
                    </div>
                    @endif

                    @if($guideIsParent)
                    <div class="border-b pb-4">
                        <h3 class="font-semibold text-gray-800 mb-2">❓ How do I see my child's grades?</h3>
                        <p class="text-gray-600 text-sm">Go to your Dashboard and click <strong>"View Full Details"</strong> on your child's card (or tap the <strong>Assignments Completed</strong> counter). The <strong>Completed Assignments</strong> and <strong>Attendance</strong> tabs show scores, feedback and attendance history.</p>
                    </div>
                    @endif

                    @if($guideIsTutor)
                    <div class="border-b pb-4">
                        <h3 class="font-semibold text-gray-800 mb-2">❓ I'm a tutor and I can't see my classes.</h3>
                        <p class="text-gray-600 text-sm">Classes need to be assigned to you by an <strong>Administrator</strong>. Please contact the admin to ensure you've been assigned to the appropriate classes.</p>
                    </div>
                    @endif

                    <div class="border-b pb-4">
                        <h3 class="font-semibold text-gray-800 mb-2">❓ The page looks strange or isn't working properly.</h3>
                        <p class="text-gray-600 text-sm">Try refreshing the page (F5 or Ctrl+R). Clear your browser cache if issues persist. Make sure you're using a modern browser (Chrome, Firefox, Edge, or Safari). If the problem continues, contact support.</p>
                    </div>

                    @if($guideUser->isAdmin())
                    <div class="border-b pb-4">
                        <h3 class="font-semibold text-gray-800 mb-2">❓ I'm an administrator but I can't see the Payments menu.</h3>
                        <p class="text-gray-600 text-sm">Payments are restricted to the <strong>CEO</strong> account only. Administrators do not see the Payments link, and opening the payment pages directly returns a <strong>"403 Forbidden"</strong> error. If you believe you should have this access, ask the CEO about upgrading your role.</p>
                    </div>
                    @endif

                    @if($guideIsAdmin)
                    <div class="border-b pb-4">
                        <h3 class="font-semibold text-gray-800 mb-2">❓ Can an administrator grade assignments, or only the tutor?</h3>
                        <p class="text-gray-600 text-sm">Both can. Tutors grade their own assignments, and <strong>Administrators / the CEO</strong> can grade any submission from <strong>Academics → Assignment Review → "Review &amp; Grade Submissions"</strong>. A tutor trying to open another tutor's assignment gets a "403 Forbidden" page.</p>
                    </div>
                    @endif

                    @if($guideIsParent)
                    <div class="border-b pb-4">
                        <h3 class="font-semibold text-gray-800 mb-2">❓ How do I contact the school as a parent?</h3>
                        <p class="text-gray-600 text-sm">Click <strong>"Message the School"</strong> on your dashboard, or <strong>"Messages"</strong> in the menu, then click the name of the CEO or an administrator in the list — or the blue <strong>Send message</strong> button beside it. The chat opens on the next screen: type your message and press <strong>Send</strong>. Your conversation thread keeps the full history, and the school is notified instantly.</p>
                    </div>
                    @endif

                    <div class="border-b pb-4">
                        <h3 class="font-semibold text-gray-800 mb-2">❓ Who can I message?</h3>
                        <p class="text-gray-600 text-sm">
                            @if($guideIsParent)
                                You can message the <strong>CEO</strong> and every <strong>administrator</strong>. Replies stay in the same private thread.
                            @elseif($guideIsLearner)
                                You can message the school and <strong>your own tutors</strong>. Replies stay in the same private thread.
                            @elseif($guideIsTutor)
                                You can message the school and the <strong>learners in your classes</strong>. Replies stay in the same private thread.
                            @else
                                You can message parents, tutors, learners and the other administrators. Anyone outside your allowed contacts gets a "403 Forbidden" page.
                            @endif
                        </p>
                    </div>

                    <div>
                        <h3 class="font-semibold text-gray-800 mb-2">❓ How do I log out?</h3>
                        <p class="text-gray-600 text-sm">Click the orange <strong>"Logout"</strong> button on the right of the blue top bar (there is also a logout icon at the bottom of the left menu). On mobile, tap the menu button <i class="fas fa-bars"></i> first, then use the logout icon at the bottom of the menu.</p>
                    </div>
                </div>

                <div class="mt-8 p-6 bg-blue-50 rounded-xl text-center">
                    <h3 class="text-lg font-semibold text-gray-800 mb-2">📞 Still Need Help?</h3>
                    <p class="text-gray-600">If you couldn't find an answer in this guide, please contact the system <strong>Administrator</strong> or the school's support team for further assistance.</p>
                </div>
            </section>

        </div>
    </div>
</div>
@endsection
