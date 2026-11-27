@if(session('success'))
<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-800">
    {{ session('success') }}
</div>
@endif

@if($errors->any())
<div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800">
    <p class="font-bold">Please review the following:</p>
    <ul class="mt-1 list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
</div>
@endif
