# CMIS Hearing and Stage History

Record dated stage changes, hearings, and adjournments on the Case Summary Review
page. Events are appended separately from the case snapshot and follow-ups.
Use Edit to change the current stage. A changed status requires an effective
date, and the snapshot and stage event are saved in the same transaction.
Unchanged status does not create an event. Use the separate review form for
hearings, adjournments, or past stage changes. Those manual events do not
overwrite the snapshot, hearing dates, or verification.

- Stage change: enter the new stage exactly as it appears in Case Summary.
- Hearing: enter what happened; add the next hearing date if known.
- Adjournment: enter the recorded reason; add the next hearing date if known.
- The event date is the date it happened, not the date staff entered it.
- Stage days are shown only when the latest dated stage change matches the
  current snapshot stage. Otherwise the review shows "Stage start not recorded."
  No historical dates are inferred. Stage days and days since the last hearing
  are different measures; neither establishes the cause of a delay.
- Case detail access and district/PNGO scope apply. Recording additionally
  requires the existing Add Case Summary Follow-up permission.

Deployment requires the new table migration before opening Case Summary Review.
It neither backfills nor modifies existing case records. Rolling it back drops
the event table and its history. Dashboard-wide stage and adjournment analysis
uses only recorded history. The dashboard reports median days by current
stage for pending cases whose latest stage event matches their snapshot,
with coverage shown separately. Hearing and adjournment charts cover the
current month and previous five calendar months. They count one entry per
case and date, with adjournment taking precedence. The reasons chart groups
recorded wording without merging synonyms and requires case-detail access.
