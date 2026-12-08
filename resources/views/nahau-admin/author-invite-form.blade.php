<div class="mh" data-w="480px">
    <h3>Add Contributor</h3>
    <button type="button" class="x" data-close aria-label="Close">✕</button>
</div>
<form id="authorInviteForm" method="POST" action="{{ route('admin.nahau.authors.inviteStore') }}" data-ajax data-ok="Invitation sent">
    @csrf
    <div class="mb">
        <div class="row2">
            <div class="f">
                <label for="invFirst">First name</label>
                <input id="invFirst" name="first_name" type="text" required maxlength="80" placeholder="e.g. Amina" autocomplete="given-name">
                <span class="err" data-err="first_name"></span>
            </div>
            <div class="f">
                <label for="invLast">Last name</label>
                <input id="invLast" name="last_name" type="text" required maxlength="80" placeholder="e.g. Hassan" autocomplete="family-name">
                <span class="err" data-err="last_name"></span>
            </div>
        </div>
        <div class="f">
            <label for="invEmail">Email</label>
            <input id="invEmail" name="email" type="email" required maxlength="160" placeholder="contributor@example.com" autocomplete="email">
            <span class="err" data-err="email"></span>
        </div>
        <div class="f">
            <label for="invRole">Role</label>
            <input id="invRole" name="role" type="text" value="Contributor (Author)" readonly aria-readonly="true" tabindex="-1" style="background:var(--hov);color:var(--mut);cursor:not-allowed;font-weight:700">
            <small>An invitation email will be sent so the Contributor can set their password and sign in.</small>
        </div>
    </div>
    <div class="mf">
        <div class="sp"></div>
        <button type="button" class="btn sec" data-close>Cancel</button>
        <button type="submit" class="btn">Send Invitation</button>
    </div>
</form>
