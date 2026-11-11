## My system: BasuraSked: Garbage Collection Tracker

**Developer:** Sheryn Samson (BSIT-3D)

### The problem in my own words
Residents in Sta. Lumina struggle with unpredictable garbage collection schedules, leading to trash being left outside on incorrect days. Additionally, missed pickups are currently only reported via phone calls and never formally recorded or tracked. BasuraSked solves this by publishing zone-specific collection schedules and providing a centralized tracking system for missed pickups and resolutions.

### Roles
| Role | What they can do |
| --- | --- |
| Resident | View their own zone's collection schedule and report missed pickups. |
| Collection Crew | Check in and update collection completion status for assigned zones. |
| Environment Office | Manage zones, create/update schedules, and close/resolve missed pickup reports. |

### Resources (my database tables)
| Resource | Fields |
| --- | --- |
| Zones | id, name, description, created_at |
| Collection Schedules | id, zone_id, garbage_type, collection_day, created_at |
| Missed Pickup Reports | id, zone_id, resident_id, status, report_date, resolved_at, created_at |

### Key feature
Residents can only view their own zone's schedule, and missed pickup reports must remain open until officially resolved. This must be checked in PHP on the server side to prevent unauthorized bypasses or tampering through direct API manipulation.

### Rules (who can do what)
- Residents can only view schedules for their assigned zone and file missed pickup reports.
- Collection crew members can only update pickup statuses for their assigned zones.
- Only the environment office has permission to manage zones, schedules, and close missed pickup reports.