@include('docs.tenant.intro')

@foreach($sections as $section)
    @includeIf('docs.tenant.sections.' . $section['id'])
@endforeach
