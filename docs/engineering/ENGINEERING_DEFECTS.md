# Engineering defect inventory

| ID | Verified source finding | Disposition |
| --- | --- | --- |
| ENG-NOTIFY-01 | `portal/principal/communications.php` returned queued success for bulk messages with no queue, write or gateway call. | Returns HTTP 503 with an explicit unavailable state. The client uses the server message. Verified with authenticated synthetic HTTP. |
| ENG-NOTIFY-02 | The same route returned a sent count for bulk absence notifications without a gateway call. Its single-notification button displayed a sent alert without making a request. | Bulk returns HTTP 503 and was verified with authenticated synthetic HTTP. Single action reports unavailable in code. |

Delivery work requires a verified school and recipient scope, an idempotent absence-notification key, an auditable queue and a way to confirm delivery. A future implementation should use `portal/lib/notify.php` and expose separate states for simulated, accepted or queued, delivered on confirmation, and failure. A provider accepting a request does not establish delivery.

## Principal notification delivery acceptance

- An authorized Principal can submit only to verified recipients for their assigned school. A stale assignment, revoked family link, wrong role or cross-school recipient is denied before queueing.
- Retries and overlapping bulk requests deduplicate by approved notification event and recipient. The queue records its outcome and authority without placing message content or contact information in general-purpose logs.
- All sends use the existing gateway. Simulated, queued or accepted, delivery confirmed, and failure states have separate UI labels and audit outcomes. Repeated callbacks cannot duplicate or regress a terminal state.
- Synthetic tests cover permitted and denied recipients, duplicate prevention, queued and simulated responses, delivery confirmation, and failure. Real sending remains a separate rollout decision.
