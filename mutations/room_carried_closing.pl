# Only a session still open at the instant is carried: one over at midnight stays on its own day.
s/ AND room\.\{\$close\} > :closed\"/ AND room.{\$close} >= :closed - 86400\"/;
