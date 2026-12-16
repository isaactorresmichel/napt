<?php

namespace Crayon\Entity;

interface DataType {

    /**
     * Register custom data type.
     * @return mixed
     */
    public static function registerDataType();

    /**
     * Returns custom data type ID.
     * @return mixed
     */
    public static function getDataTypeId();
}
