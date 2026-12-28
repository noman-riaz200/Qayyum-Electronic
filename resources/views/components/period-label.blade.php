@props(['period'])

<span class="num" dir="ltr">{{ \App\Support\Format::date($period->from) }}</span>
to
<span class="num" dir="ltr">{{ \App\Support\Format::date($period->to) }}</span>
