# Read only the price order in an appended answer (R12): a next page the server no longer narrows by price is appended
# under pages that are.
s/    return dropsOrder\(response\) \|\| \(kept !== null && kept !== state\.price\);/    return dropsOrder(response);/;
