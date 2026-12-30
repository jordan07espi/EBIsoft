<?php
function churchToday(): string {
    return (new DateTimeImmutable('now',new DateTimeZone('America/Guayaquil')))->format('Y-m-d');
}
