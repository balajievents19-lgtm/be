# Room Allocation implementation

**Date:** 23 December 2026  
**Scope:** Staff-only hotel, guest, and room allocation for Balaji Royal Events.  
**Public website:** Guest records are not published on Nuxt pages.

## What staff can do

- Create and edit events, hotels, rooms, and guests in Filament under Operations → Room Allocation.
- Import guests from CSV or Excel `.xlsx`. Duplicate names/mobiles on the same event are skipped.
- Export guests and allocations as CSV.
- Allocate rooms manually, auto-allocate remaining guests, transfer by reallocating, check guests in and out.
- Keep family/group members together during auto-allocation when the same room still has capacity.
- Open a manual WhatsApp `wa.me` link for allocation, check-in, and missing ID reminders. The API always returns `sent: false` until staff confirm the message themselves.
- Store ID proof type and last 4 characters. Full ID numbers are not saved. Proof files stay on the private `local` disk and `id_proof_path` is hidden from API JSON.

## Access control

- Super Admin and Room Allocation Manager can manage inventory and all events.
- Room Reception can view and operate only assigned events.
- Content Manager and unauthenticated users cannot read `/api/room-events`.
- Unauthenticated `GET /api/room-events` returns 401.

## Integrity rules

- One active allocation per guest. Reallocation updates that record and writes audit history.
- Room capacity includes extra beds and cannot overflow.
- Check-in requires an allocation. Check-out requires check-in.
- Additive migrations only:
  - `2026_11_01_120000_create_room_allocation_tables`
  - `2026_12_23_001000_extend_room_allocation_guest_operations`

## WhatsApp

No WhatsApp Business API credential is configured. Staff use the generated `wa.me` URL. The system does not claim that an external message was sent.

## Tests

`backend/tests/Feature/RoomAllocation/RoomAllocationModuleTest.php` covers:

- unauthenticated 401
- content manager 403
- guest create, CSV import, duplicate skip
- manual allocation, capacity overflow, duplicate room occupancy
- check-in and check-out
- auto-allocation
- reallocation of the same active record
- guest update and search
- hotel and room occupancy
- private ID proof upload/download
- WhatsApp fallback `sent: false`
- family auto-allocation into the same room
- reception cannot create hotels or read unassigned events
- allocation CSV export

Playwright asserts the public API stays unreadable.

## Production verification

First deployed in commit `4413d7f796271f03936596a95435f01246685f84` by Deploy production run `51151323820`. Current production commit after the report deploy is `a2ce2a116d9ee2266255c73e14b0ed1702f9c2f9`.

Live on 23 December 2026:

- Unauthenticated `GET https://www.balajiroyalevents.com/api/room-events` returned 401.
- `GET https://www.balajiroyalevents.com/admin/room-allocation` redirected to `/admin/login`.
- Public homepage, gallery, packages, and contact pages remained available.
- After report deploy `51153042197`, homepage `/` returned 200 and `/api/room-events` still returned 401.

Live Filament create/edit was not exercised because no admin session was used. WhatsApp Business sending was not claimed.
