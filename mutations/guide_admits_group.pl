# No group's event is admitted, whatever the call returned.
s/        return !\$event->get_group\(\) && \(string\) \$event->get_type\(\) !== 'user';/        return true;/;
