@php
    $map = ['published' => 'ok', 'active' => 'blue', 'hired' => 'ok', 'confirmed' => 'ok', 'pending_approval' => 'warn', 'approved' => 'blue', 'proposed' => 'warn', 'rejected' => 'bad', 'cancelled' => 'bad', 'withdrawn' => '', 'closed' => '', 'draft' => '', 'archived' => '', 'duplicate' => ''];
@endphp
<span class="tag {{ $map[$status] ?? '' }}">{{ __(plain_status($status)) }}</span>
