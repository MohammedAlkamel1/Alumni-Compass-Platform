<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class MessageSeeder extends Seeder
{
    public function run(): void
    {
        $bookings = Booking::all();
        $pairs = [];

        $studentMsgs = [
            "السلام عليكم أستاذ، كيف حالك؟",
            "هل يناسبك الموعد الذي حجزته للجلسة؟",
            "أتطلع للجلسة كثيراً للاستفادة من خبرتك.",
            "عندي بعض الأسئلة بخصوص مسار العمل البرمجي في اليمن.",
            "هل من الممكن مراجعة سيرتي الذاتية قبل الجلسة؟",
            "شكراً لك جزيلاً أستاذي الفاضل.",
            "تمام، سأحضر في الموعد المحدد.",
            "هل نستخدم رابط زوم نفسه؟",
            "لقد قمت بتعديل النقاط التي ذكرتها لي سابقاً.",
            "أتمنى لك يوماً سعيداً."
        ];

        $mentorMsgs = [
            "وعليكم السلام ورحمة الله وبركاته، أهلاً بك يا بني.",
            "نعم الموعد مناسب جداً، سأكون متواجداً إن شاء الله.",
            "أهلاً بك، وأنا أسعد بمشاركتك خبرتي والإجابة على تساؤلاتك.",
            "بالتأكيد، جهز أسئلتك وسنناقشها بالتفصيل.",
            "أرسل لي سيرتك الذاتية وسألقي عليها نظرة فاحصة.",
            "تم إرسال رابط الجلسة، نلتقي هناك.",
            "العفو، هذا واجبي. بالتوفيق لك.",
            "نعم، رابط زوم هو نفسه الموضح في تفاصيل الحجز.",
            "ممتاز، سأطلع على التعديلات في جلستنا القادمة.",
            "أتطلع لجلسة مثمرة معك اليوم."
        ];

        foreach ($bookings as $booking) {
            $key = "{$booking->mentee_user_id}_{$booking->mentor_user_id}";
            
            if (isset($pairs[$key])) {
                continue;
            }

            $conversation = Conversation::create([
                'type' => 'direct',
                'created_by' => $booking->mentee_user_id,
                'last_message_at' => $booking->created_at->addHours(4),
                'created_at' => $booking->created_at,
                'updated_at' => $booking->created_at->addHours(4),
            ]);

            $pairs[$key] = $conversation->id;

            ConversationParticipant::create([
                'conversation_id' => $conversation->id,
                'user_id' => $booking->mentee_user_id,
                'last_read_at' => $booking->created_at->addHours(5),
                'created_at' => $booking->created_at,
                'updated_at' => $booking->created_at,
            ]);

            ConversationParticipant::create([
                'conversation_id' => $conversation->id,
                'user_id' => $booking->mentor_user_id,
                'last_read_at' => $booking->created_at->addHours(5),
                'created_at' => $booking->created_at,
                'updated_at' => $booking->created_at,
            ]);

            $numMsgs = 6; 
            for ($m = 0; $m < $numMsgs; $m++) {
                $isStudent = ($m % 2 === 0);
                $senderId = $isStudent ? $booking->mentee_user_id : $booking->mentor_user_id;
                $body = $isStudent ? $studentMsgs[$m % count($studentMsgs)] : $mentorMsgs[$m % count($mentorMsgs)];
                
                $msgTime = $booking->created_at->copy()->addMinutes(10 * $m + 5);

                Message::create([
                    'conversation_id' => $conversation->id,
                    'sender_user_id' => $senderId,
                    'body' => $body,
                    'message_type' => 'text',
                    'metadata' => null,
                    'read_at' => $msgTime->copy()->addMinutes(5),
                    'created_at' => $msgTime,
                    'updated_at' => $msgTime,
                ]);
            }
        }
    }
}
