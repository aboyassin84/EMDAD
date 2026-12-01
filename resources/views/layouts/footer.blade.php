<footer class="bg-dark text-center text-white py-1 border-top no-print">
    <div class="container">
       <div>
        جميع الحقوق محفوظة &copy; {{ date('Y') }}
        {{ trim((string) config('app.company_name', 'شركة إمداد')) }}
    </div>
</footer>
<style>
@media print {
    .no-print {
        display: none !important;
    }
}
</style>