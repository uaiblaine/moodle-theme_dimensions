/**
 * The event types: what the reader will do at an event (join a videoconference, sit an assessment, mark attendance, or
 * something else with a time), read from the module the event belongs to. The server's twin is local\calendar\kinds:
 * the two maps are one map, pinned equal by tests/local/calendar/kinds_test.php, so the type a dot is coloured by is the
 * type the server filtered by.
 *
 * @module     theme_dimensions/calendar/kinds
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const r=["videoconference","assessment","presence","other"],n={bigbluebuttonbn:"videoconference",googlemeet:"videoconference",zoom:"videoconference",jitsi:"videoconference",quiz:"assessment",assign:"assessment",attendance:"presence"},t=e=>Object.prototype.hasOwnProperty.call(n,e.modulename)?n[e.modulename]:"other",s=(e,o)=>{switch(o){case"videoconference":return e.calendar_kind_videoconference;case"assessment":return e.calendar_kind_assessment;case"presence":return e.calendar_kind_presence;default:return e.calendar_kind_other}};export{r as KINDS,n as MODULES,s as kindLabel,t as kindOf};
