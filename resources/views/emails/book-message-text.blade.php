مكتبة فايز بن سعيد الزهراني

رسالة جديدة بخصوص «{!! $bookMessage->book->title !!}»

المرسل
{!! $bookMessage->name !!} <{!! $bookMessage->email !!}>
تاريخ الرسالة {{ $bookMessage->created_at->format('Y-m-d H:i T') }}

نص الرسالة
{!! $bookMessage->message !!}

اضغط على «رد» في بريدك لمراسلة القارئ مباشرة.

لوحة التحكم
{!! route('admin.messages.index') !!}
