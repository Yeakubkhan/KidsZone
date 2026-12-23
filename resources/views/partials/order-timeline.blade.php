@if($order->status === 'cancelled')
    <div class="flash flash-error"><i class="fa-solid fa-ban"></i> This order has been cancelled.</div>
@else
    @php
        $steps = \App\Models\Order::timelineSteps();
        $currentIndex = array_search($order->status, $steps);
    @endphp
    <ol class="timeline">
        @foreach($steps as $i => $step)
            <li class="{{ $i <= $currentIndex ? 'done' : '' }}">{{ $step }}</li>
        @endforeach
    </ol>
@endif
