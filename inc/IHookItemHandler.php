<?php

interface PluginSmartassignItemHandlerInterface
{
    public function itemAdded(CommonDBTM $item);

    public function itemDeleted(CommonDBTM $item);

    public function itemPurged(CommonDBTM $item);
}
