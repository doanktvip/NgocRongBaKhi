package nro.models.event.list;

import nro.models.event.Event;
import nro.repositories.EventRepository;

public class InternationalWomensDay extends Event {

    @Override
    public void init() {
        super.init();
        EventRepository.loadInternationalWomensDayEvent();
    }

    @Override
    public void npc() {
    }
}
