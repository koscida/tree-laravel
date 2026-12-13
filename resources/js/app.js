import 'bootstrap/dist/js/bootstrap.bundle.min.js';

// Tabulator table library, exposed globally for use in Blade scripts.
import { TabulatorFull as Tabulator } from 'tabulator-tables';
window.Tabulator = Tabulator;


// fetch

// Exposed globally because Vite bundles this file as a module, so a plain
// function declaration is not reachable from Blade <script> blocks.
window.continuousFetch = function continuousFetch(form, button, results) {
    // Append a single progress/status message line.
    function addMessage(message, type) {
        const line = document.createElement('div');
        line.className = 'alert alert-' + type + ' py-2 mb-2';
        line.textContent = message;
        results.appendChild(line);
    }

    // Show the final completion state and a link to step 2.
    function showDone(nextUrl) {
        addMessage('Done.', 'success');

        const link = document.createElement('a');
        link.className = 'btn btn-success mt-2';
        link.href = nextUrl;
        link.textContent = 'Go to Next Step';
        results.appendChild(link);
    }

    // Send one import batch request; re-submit when more remain.
    async function submitBatch() {
        const formData = new FormData(form);

        try {
            addMessage('Submitting', 'info');

            // Use getAttribute because an input named "action" shadows form.action.
            const response = await fetch(form.getAttribute('action'), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': formData.get('_token'),
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
            });

            let data = null;
            try {
                data = await response.json();
            } catch (e) {
                data = null;
            }

            // Handle non-200 responses as errors.
            if (!response.ok) {
                const message = data && data.message ? data.message : 'Something went wrong';
                addMessage(message, 'danger');
                button.disabled = false;
                return;
            }

            const message = data && data.message ? data.message : 'Batch completed.';
            const status = data ? data.status : null;

            if (status === 'pending') {
                addMessage(message, 'info');
                // Submit again to import the next batch.
                await submitBatch();
                return;
            }

            if (status === 'done') {
                addMessage(message, 'success');
                showDone(data.next_url);
                return;
            }

            if (status === 'error') {
                addMessage(message, 'danger');
                button.disabled = false;
                return;
            }

            addMessage('Something went wrong', 'danger');
            button.disabled = false;
        } catch (error) {
            addMessage('Something went wrong', 'danger');
            button.disabled = false;
        }
    }

    // Intercept the form submit and start the AJAX batch loop.
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        button.disabled = true;
        results.innerHTML = '';
        submitBatch();
    });
};
