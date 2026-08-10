<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Trial Class Booking</title>

    {{-- Remove this if Tailwind is already bundled through Vite --}}
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="min-h-screen bg-slate-100 text-slate-900">

    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:py-12">

        {{-- Header --}}
        <header class="mb-8">
            <div class="mb-3 inline-flex items-center rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">
                Ottodot Take-Home Demo
            </div>

            <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">
                Trial Class Booking
            </h1>

            <p class="mt-2 max-w-xl text-sm leading-6 text-slate-500">
                Select a child, choose a trial class, and simulate the payment flow.
            </p>
        </header>


        {{-- Parent / Child --}}
        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-6">

            <div class="grid gap-5 sm:grid-cols-2">

                <div>
                    <label
                        for="parent"
                        class="mb-2 block text-sm font-semibold text-slate-700">
                        Parent
                    </label>

                    <select
                        id="parent"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                        <option value="">Select parent</option>

                        @foreach ($parents as $parent)
                        <option value="{{ $parent->id }}">
                            {{ $parent->name }}
                        </option>
                        @endforeach
                    </select>
                </div>


                <div>
                    <label
                        for="student"
                        class="mb-2 block text-sm font-semibold text-slate-700">
                        Child
                    </label>

                    <select
                        id="student"
                        disabled
                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm outline-none transition disabled:cursor-not-allowed disabled:bg-slate-100 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                        <option value="">Select child</option>
                    </select>
                </div>

            </div>

        </section>


        {{-- Trial Classes --}}
        <section class="mt-6">

            <div class="mb-4 flex items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold">
                        Trial Classes
                    </h2>

                    <p class="text-sm text-slate-500">
                        Choose an available class.
                    </p>
                </div>

                <span
                    id="class-count"
                    class="rounded-full bg-slate-200 px-3 py-1 text-xs font-medium text-slate-600">
                    {{ $trialClasses->count() }} classes
                </span>
            </div>


            <div id="classes" class="space-y-4">

                @foreach ($trialClasses as $trialClass)

                @php
                $available = max(
                0,
                $trialClass->capacity - $trialClass->confirmed_count
                );
                @endphp

                <article
                    class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200"
                    data-class-id="{{ $trialClass->id }}">

                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">

                        <div class="min-w-0">

                            <h3 class="font-bold text-slate-900">
                                {{ $trialClass->title }}
                            </h3>

                            <p class="mt-1 text-sm text-slate-500">
                                {{ $trialClass->starts_at->format('D, M j, Y • H:i') }}
                            </p>

                            <div class="mt-4 flex flex-wrap gap-2">

                                <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                                    Capacity: {{ $trialClass->capacity }}
                                </span>

                                <span
                                    class="availability-badge inline-flex items-center rounded-full px-3 py-1 text-xs font-medium
                                    {{ $available > 0
                                        ? 'bg-emerald-100 text-emerald-700'
                                        : 'bg-red-100 text-red-700'
                                    }}">
                                    {{ $available > 0
                                        ? $available . ' seat' . ($available > 1 ? 's' : '') . ' available'
                                        : 'Class full'
                                    }}
                                </span>

                            </div>

                        </div>


                        <button
                            type="button"
                            class="book-button inline-flex w-full shrink-0 items-center justify-center rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:bg-slate-300 sm:w-auto"
                            data-class-id="{{ $trialClass->id }}"
                            {{ $available <= 0 ? 'disabled' : '' }}>
                            Book Trial
                        </button>

                    </div>

                </article>

                @endforeach

            </div>

        </section>


        {{-- Booking Result --}}
        <section
            id="booking-panel"
            class="mt-6 hidden rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-6">

            <div class="flex items-start justify-between gap-4">

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">
                        Current Booking
                    </p>

                    <h2
                        id="booking-title"
                        class="mt-1 text-lg font-bold">
                        Booking
                    </h2>
                </div>

                <span
                    id="booking-status"
                    class="rounded-full px-3 py-1 text-xs font-semibold">
                </span>

            </div>


            <div
                id="payment-panel"
                class="mt-6 rounded-xl bg-slate-50 p-4">

                <p class="text-sm font-medium text-slate-700">
                    Simulate payment
                </p>

                <p class="mt-1 text-xs leading-5 text-slate-500">
                    The payment endpoint is mocked for this take-home task.
                </p>

                <div class="mt-4 grid grid-cols-2 gap-3">

                    <button
                        id="payment-success"
                        type="button"
                        class="rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50">
                        Payment Success
                    </button>

                    <button
                        id="payment-failure"
                        type="button"
                        class="rounded-xl bg-red-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-50">
                        Payment Failure
                    </button>

                </div>

            </div>


            <div
                id="result-message"
                class="mt-4 hidden rounded-xl p-4 text-sm">
            </div>

        </section>


        {{-- Loading --}}
        <div
            id="loading"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/30 px-4 backdrop-blur-sm">
            <div class="rounded-2xl bg-white px-6 py-5 text-center shadow-xl">

                <div class="mx-auto h-6 w-6 animate-spin rounded-full border-2 border-slate-200 border-t-indigo-600"></div>

                <p class="mt-3 text-sm font-medium text-slate-700">
                    Processing...
                </p>

            </div>
        </div>

    </div>

    <script id="parent-data" type="application/json">
        @json($parentData)
    </script>

    <script>
        const parentDataElement = document.getElementById('parent-data');
        const parents = JSON.parse(parentDataElement.textContent);
        const parentSelect = document.getElementById('parent');
        const studentSelect = document.getElementById('student');

        const bookingPanel = document.getElementById('booking-panel');
        const bookingStatus = document.getElementById('booking-status');
        const bookingTitle = document.getElementById('booking-title');

        const paymentPanel = document.getElementById('payment-panel');
        const paymentSuccess = document.getElementById('payment-success');
        const paymentFailure = document.getElementById('payment-failure');

        const resultMessage = document.getElementById('result-message');
        const loading = document.getElementById('loading');

        let currentBookingId = null;


        function setLoading(value) {
            loading.classList.toggle('hidden', !value);
            loading.classList.toggle('flex', value);
        }


        function setStatus(status) {

            bookingStatus.textContent = status.replaceAll('_', ' ');

            bookingStatus.className =
                'rounded-full px-3 py-1 text-xs font-semibold';

            const classes = {
                pending_payment: 'bg-amber-100 text-amber-700',
                confirmed: 'bg-emerald-100 text-emerald-700',
                payment_failed: 'bg-red-100 text-red-700',
                cancelled: 'bg-slate-200 text-slate-600',
            };

            bookingStatus.classList.add(
                ...(classes[status] || 'bg-slate-100 text-slate-600').split(' ')
            );
        }


        function showMessage(message, type = 'success') {

            resultMessage.textContent = message;

            resultMessage.className =
                'mt-4 rounded-xl p-4 text-sm';

            if (type === 'success') {
                resultMessage.classList.add(
                    'bg-emerald-50',
                    'text-emerald-700'
                );
            } else {
                resultMessage.classList.add(
                    'bg-red-50',
                    'text-red-700'
                );
            }
        }


        function updatePaymentButtons(status) {

            const canPay = status === 'pending_payment';

            paymentSuccess.disabled = !canPay;
            paymentFailure.disabled = !canPay;

            paymentPanel.classList.toggle(
                'hidden',
                !canPay
            );
        }


        parentSelect.addEventListener('change', function() {

            const parent = parents.find(
                parent => Number(parent.id) === Number(this.value)
            );

            studentSelect.innerHTML =
                '<option value="">Select child</option>';

            if (!parent) {
                studentSelect.disabled = true;
                return;
            }

            parent.students.forEach(student => {

                const option = document.createElement('option');

                option.value = student.id;
                option.textContent = student.name;

                studentSelect.appendChild(option);
            });

            studentSelect.disabled = false;
        });


        document.querySelectorAll('.book-button').forEach(button => {

            button.addEventListener('click', async function() {

                if (!parentSelect.value || !studentSelect.value) {
                    alert('Please select a parent and child first.');
                    return;
                }

                const trialClassId = this.dataset.classId;

                setLoading(true);

                try {

                    const response = await fetch('/api/bookings', {
                        method: 'POST',

                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },

                        body: JSON.stringify({
                            parent_user_id: parentSelect.value,
                            student_id: studentSelect.value,
                            trial_class_id: trialClassId,
                        }),
                    });

                    const data = await response.json();

                    if (!response.ok) {
                        throw new Error(
                            data.message || 'Unable to create booking.'
                        );
                    }

                    currentBookingId = data.data.id;

                    bookingTitle.textContent =
                        `Booking #${currentBookingId}`;

                    setStatus(data.data.status);

                    updatePaymentButtons(data.data.status);

                    resultMessage.classList.add('hidden');

                    bookingPanel.classList.remove('hidden');

                    bookingPanel.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center',
                    });

                } catch (error) {

                    alert(error.message);

                } finally {

                    setLoading(false);
                }
            });
        });


        async function processPayment(success) {

            if (!currentBookingId) {
                return;
            }

            setLoading(true);

            paymentSuccess.disabled = true;
            paymentFailure.disabled = true;

            try {

                const response = await fetch(
                    `/api/bookings/${currentBookingId}/payment`, {
                        method: 'POST',

                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },

                        body: JSON.stringify({
                            success,
                        }),
                    }
                );

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(
                        data.message || 'Unable to process payment.'
                    );
                }

                const status = data.data.status;

                setStatus(status);

                updatePaymentButtons(status);

                showMessage(
                    data.message,
                    status === 'payment_failed' ?
                    'error' :
                    'success'
                );

            } catch (error) {

                showMessage(
                    error.message,
                    'error'
                );

                updatePaymentButtons('error');

            } finally {

                setLoading(false);
            }
        }


        paymentSuccess.addEventListener(
            'click',
            () => processPayment(true)
        );

        paymentFailure.addEventListener(
            'click',
            () => processPayment(false)
        );
    </script>

</body>

</html>