<div id="warranty-pagination" class="px-6 py-4 border-t border-slate-100 bg-slate-50/50 flex justify-center">
    @if($warranties->hasPages())
    {{ $warranties->links() }}
    @endif
</div>
