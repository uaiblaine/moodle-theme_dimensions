# A second filter is built on the last answer and drops the first.
s/withChoice\(wanted\.current \?\? filters, filter, value\)/withChoice(rows?.filters ?? [], filter, value)/;
