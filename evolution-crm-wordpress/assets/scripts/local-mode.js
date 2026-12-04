'use strict';
// ═══════════════════════════════════════════════════════════════════════════
//  Evolution CRM — Local mode shim (WordPress / LocalWP)
//  Replaces the Supabase backend with an in-browser stub so the dashboard runs
//  fully offline: data lives in localStorage, auth is auto-granted as a local
//  admin, and the login / license / pending screens are skipped.
//  This file is loaded INSTEAD of scripts/supabaseClient.js.
// ═══════════════════════════════════════════════════════════════════════════

(function () {
  // Flag read by the engine to enable local-only persistence (no cloud backend).
  window.EVOLUTION_LOCAL_MODE = true;

  var LOCAL_USER = { id: 'local-admin', uid: 'local-admin', email: 'admin@local' };

  // A profile that makes the auth flow proceed straight into the app:
  // admin role + approved status + license already accepted.
  function localProfile() {
    return {
      id: LOCAL_USER.id,
      email: LOCAL_USER.email,
      role: 'admin',
      status: 'approved',
      company_id: 'local-company',
      license_accepted_at: new Date().toISOString(),
      license_version: 'v1',
      settings: null,
      sync: null
    };
  }

  // Chainable + thenable query builder mimicking the subset of the
  // supabase-js API that the app actually calls.
  function makeBuilder(table) {
    var isProfiles = table === 'profiles';
    var builder = {
      select: function () { return builder; },
      eq: function () { return builder; },
      neq: function () { return builder; },
      order: function () { return builder; },
      limit: function () { return builder; },
      insert: function (rows) { return Promise.resolve({ data: Array.isArray(rows) ? rows : [rows], error: null }); },
      update: function () { return Promise.resolve({ data: [], error: null }); },
      delete: function () { return Promise.resolve({ data: [], error: null }); },
      upsert: function () { return Promise.resolve({ data: null, error: null }); },
      maybeSingle: function () {
        return Promise.resolve({ data: isProfiles ? localProfile() : null, error: null });
      },
      single: function () {
        return Promise.resolve({ data: isProfiles ? localProfile() : null, error: null });
      },
      // Awaiting the builder directly (e.g. list queries) resolves to an empty set.
      then: function (resolve, reject) {
        return Promise.resolve({ data: [], error: null }).then(resolve, reject);
      }
    };
    return builder;
  }

  var stub = {
    auth: {
      getSession: function () {
        return Promise.resolve({ data: { session: { user: LOCAL_USER } }, error: null });
      },
      getUser: function () {
        return Promise.resolve({ data: { user: LOCAL_USER }, error: null });
      },
      signInWithPassword: function () {
        return Promise.resolve({ data: { user: LOCAL_USER }, error: null });
      },
      signUp: function () {
        return Promise.resolve({ data: { user: LOCAL_USER }, error: null });
      },
      signOut: function () { return Promise.resolve({ error: null }); },
      // Do not invoke the callback: checkAuth() already enters the app from
      // getSession(); firing it again would re-run the login flow.
      onAuthStateChange: function () {
        return { data: { subscription: { unsubscribe: function () {} } } };
      }
    },
    from: function (table) { return makeBuilder(table); }
  };

  window.supabaseClient = stub;
  window.supabaseClientReady = Promise.resolve(stub);

  // Logout in local mode simply reloads (which auto-enters again).
  window.doLogout = function () { try { location.reload(); } catch (e) {} };

  // Privacy link handler (defined inline in the original HTML, provided here).
  window.showPrivacy = function () {
    alert('Versione locale (WordPress / LocalWP): i dati sono salvati solo nel browser (localStorage). Nessun dato viene inviato a server esterni.');
  };
})();
