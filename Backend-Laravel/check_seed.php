<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Profile;
use App\Models\MentorProfile;
use App\Models\Booking;
use App\Models\AiRequest;

echo 'Users: ' . User::count() . PHP_EOL;
echo 'Profiles: ' . Profile::count() . PHP_EOL;
echo 'MentorProfiles: ' . MentorProfile::count() . PHP_EOL;
echo 'Bookings: ' . Booking::count() . PHP_EOL;
echo 'AIRequests: ' . AiRequest::count() . PHP_EOL;

$mentor = User::where('email', 'mentor1@alumnicompass.test')->first();
if ($mentor) {
    echo 'Sample mentor: ' . $mentor->email . ' / ' . $mentor->name . PHP_EOL;
} else {
    echo 'Sample mentor not found' . PHP_EOL;
}

$studentProfile = Profile::whereHas('user', function ($query) {
    $query->where('email', 'student1@alumnicompass.test');
})->first();

if ($studentProfile) {
    echo 'Sample student CV: ' . $studentProfile->cv_filename . PHP_EOL;
    echo 'Sample student completion: ' . $studentProfile->completion_score . PHP_EOL;
} else {
    echo 'Sample student profile not found' . PHP_EOL;
}
