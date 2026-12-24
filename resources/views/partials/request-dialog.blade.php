{{-- Detajet e një kërkese; formulari i procesimit shfaqet vetëm për stafin --}}
<dialog id="detail-dialog" aria-labelledby="detail-title">
    <header><h2 id="detail-title"></h2></header>
    <div id="detail"></div>
    <div class="panel-body">
        <form class="grid" id="process-form" hidden>
            <div class="field"><label for="p-status">Vendimi</label><select id="p-status" name="status" required></select></div>
            <div class="field" id="method-field"><label for="p-method">Mënyra e pagesës</label>
                <select id="p-method" name="payment_method"><option value="cash">Para në dorë</option><option value="bank">Transfer bankar</option></select></div>
            <div class="field wide"><label for="p-note">Shënim (i detyrueshëm kur refuzohet)</label><input id="p-note" name="staff_note" maxlength="200"></div>
            <div class="wide"><button type="submit">Ruaj vendimin</button></div>
        </form>
        <p style="margin-top:1rem"><button type="button" class="secondary" data-close>Mbyll</button></p>
    </div>
</dialog>
