# Read only the price facet in an appended answer (R12): a next page without the price group, ordered as the server's
# fall, is appended under pages ordered by price.
s/    return dropsOrder\(response\) \|\| \(kept !== null && kept !== state\.price\);/    return kept !== null && kept !== state.price;/;
