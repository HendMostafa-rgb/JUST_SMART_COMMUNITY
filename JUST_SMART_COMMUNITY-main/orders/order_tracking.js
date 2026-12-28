
(() => {

    const refresh = async () => {

        try {

            const response = await fetch(
                window.ORDER_TRACKING_URL,
                {
                    headers: {
                        'Accept': 'application/json'
                    },
                    cache: 'no-store'
                }
            );

            if (!response.ok) {
                throw new Error(`Tracking request failed: ${response.status}`);
            }

            const data = await response.json();

            if (!Array.isArray(data.orders)) {
                throw new Error('Invalid tracking response.');
            }

            data.orders.forEach(order => {

                const card = document.querySelector(
                    `[data-order-id="${order.id}"]`
                );

                if (!card) {
                    return;
                }

                const status = card.querySelector('.live-status');
                const payment = card.querySelector('.live-payment');

                if (
                    status &&
                    status.textContent.trim().toLowerCase() !== order.status
                ) {

                    status.textContent =
                        order.status.charAt(0).toUpperCase() +
                        order.status.slice(1);

                    status.className = `status ${order.status} live-status`;

                    const steps = card.querySelectorAll('.progress-step');
                    const line = card.querySelector('.progress-line');

                    if (steps.length === 2) {

                        steps[0].classList.add('active');

                        steps[1].classList.toggle(
                            'active',
                            order.status === 'completed'
                        );

                        line?.classList.toggle(
                            'active',
                            order.status === 'completed'
                        );
                    }

                    if (order.status === 'completed') {
                        card.querySelector('.cancel-btn')?.remove();
                    }
                }

                if (
                    payment &&
                    payment.textContent.trim().toLowerCase() !== order.payment_status
                ) {

                    payment.textContent =
                        order.payment_status.charAt(0).toUpperCase() +
                        order.payment_status.slice(1);

                    payment.className = `${order.payment_status} live-payment`;

                    if (order.payment_status === 'paid') {
                        card.querySelector('.payment-btn')?.remove();
                        card.querySelector('.cancel-btn')?.remove();
                    }
                }

            });

            const stamp = document.getElementById('tracking-updated');

            if (stamp) {
                stamp.textContent =
                    `Last updated: ${new Date().toLocaleTimeString()}`;
            }

        } catch (error) {

            const stamp = document.getElementById('tracking-updated');
            if (stamp) {
                stamp.textContent = 'Unable to refresh order status. Showing the last available update.';
            }

        }
    };

    refresh();

    window.setInterval(refresh, 2000);

})();
